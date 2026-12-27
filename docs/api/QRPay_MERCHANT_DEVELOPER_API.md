# QRPay merchant developer payment API

**Purpose:** Document the repository's separate QRPay client-credential and hosted checkout integration.  
**Audience:** Merchant server developers and payment integration engineers.  
**Status:** Implementation-grounded integration guide; verify environment credentials and provider configuration before use.  
**Last reviewed:** 2026-12-27

## 1. Scope and separation

This interface is distinct from the merchant application API at /merchant-api. A merchant uses its authenticated merchant application account to manage developer credentials, then uses its client_id/client_secret pair from a trusted server to obtain a short-lived access token for QRPay payment creation.

The JSON API has separate sandbox and production paths. The hosted checkout pages are browser routes. Do not call the browser checkout a webhook API.

## 2. Endpoints

| Environment | Token request | Create payment request |
|---|---|---|
| Sandbox | POST /pay/sandbox/api/v1/authentication/token | POST /pay/sandbox/api/v1/payment/create |
| Production | POST /pay/api/v1/authentication/token | POST /pay/api/v1/payment/create |

The routes are registered under /pay, directly under Laravel API middleware. They are not prefixed by /api.

## 3. Obtain developer credentials

An authenticated merchant can manage developer credentials through the merchant API:

| Method | Path | Purpose |
|---|---|---|
| GET | /merchant-api/merchant/developer/api | List active credentials |
| POST | /merchant-api/merchant/developer/api/key/generate | Generate a named credential |
| POST | /merchant-api/merchant/developer/api/mode/update | Switch sandbox/production mode |
| POST | /merchant-api/merchant/developer/api/key/delete | Delete a credential |

The key-generation controller accepts a required name (string, maximum 100 characters) and creates a client_id and client_secret with initial sandbox mode and active status. The reviewed controller's success response is a message response; the credential values are not shown in that response. Confirm the merchant panel's credential display behavior in the target deployment before automating provisioning.

Store the secret only in a trusted server-side secret manager. Never embed client_secret in browser JavaScript, native mobile binaries, public repositories or analytics.

## 4. Request a short-lived access token

Example request:

~~~http
POST /pay/sandbox/api/v1/authentication/token
Content-Type: application/json
Accept: application/json
~~~

~~~json
{
  "client_id": "YOUR_SANDBOX_CLIENT_ID",
  "secret_id": "YOUR_SANDBOX_CLIENT_SECRET"
}
~~~

The controller validates both values against developer_api_credentials, checks that they match the environment selected by the URL path, and compares them case-sensitively. A sandbox URL requires credentials in sandbox mode; the production URL requires credentials in production mode.

Successful token responses are generated through the QRPay payment response helper and include:

- access_token: generated opaque bearer token;
- expire_time: 600 seconds.

The controller also creates a payment_order_requests record containing a separate token, transaction ID and the merchant/developer credential relation. The temporary access token expires after 600 seconds. Obtain a fresh token after expiry.

Do not confuse this access_token with the separate checkout token returned during payment creation.

## 5. Create a payment request

Send the access token as a Bearer token:

~~~http
POST /pay/sandbox/api/v1/payment/create
Authorization: Bearer <access_token>
Content-Type: application/json
Accept: application/json
~~~

The inspected payment controller validates the following request fields:

| Field | Requirement |
|---|---|
| custom | Optional string, maximum 255 characters |
| amount | Required string, numeric and greater than zero |
| currency | Required string; must exist in the currencies.code table |
| return_url | Required valid URL |
| cancel_url | Required valid URL |

Example shape:

~~~json
{
  "custom": "ORDER-REFERENCE-1001",
  "amount": "1250.00",
  "currency": "KES",
  "return_url": "https://merchant.example/payments/return",
  "cancel_url": "https://merchant.example/payments/cancel"
}
~~~

On successful validation, the controller updates the payment request record and returns:

- token: checkout token used to locate the payment request and construct the hosted checkout URL;
- payment_url: URL the customer should visit to authenticate and review the payment.

The response also includes the request status through the QRPay payment response helper.

The controller checks the selected route environment against the developer credential's current mode. A sandbox credential is rejected on the production route and vice versa.

## 6. Customer checkout handoff

Redirect the customer to payment_url using the browser. The route file provides the hosted checkout flow:

- Sandbox authentication form and verification: /pay/sandbox/v1/user/authentication/...
- Sandbox payment preview and submission: /pay/sandbox/v1/user/payment/...
- Production authentication form and verification: /pay/v1/user/authentication/...
- Production payment preview and submission: /pay/v1/user/payment/...

The browser checkout requires customer authentication and may require email verification. The browser route is not the same as the JSON payment-create route.

The accepted return_url and cancel_url are redirect destinations held with the payment request. The reviewed API flow establishes a payment URL and browser completion path, but does not establish a general authenticated merchant server-to-server webhook contract. Do not treat a browser redirect as authoritative confirmation of payment. Verify final status through the supported merchant transaction/reporting surface and an independently reviewed reconciliation process.

## 7. Token and transaction lifecycle notes

- The access token is valid for 600 seconds according to the controller.
- The payment request is checked for CREATED status before payment creation proceeds.
- Expired request records are marked expired or removed by the controller's cleanup method when token generation occurs.
- The payment-create endpoint rejects missing/invalid/expired token or non-CREATED state.
- No shared Idempotency-Key contract is defined by these routes. A client timeout after payment creation must not be handled by blindly issuing a second payment request.
- The API's returned token and access_token are different values with different purposes. Keep them distinct in code and logs.

## 8. Integration checklist

1. Obtain sandbox credentials and test the complete token → create → browser checkout flow.
2. Verify amount and currency formatting against the merchant's order record before creating the request.
3. Generate an unguessable internal order reference for the optional custom field; do not place personal data or secrets there.
4. Persist merchant order ID, QRPay checkout token, payment request transaction reference and final status.
5. Restrict return_url and cancel_url to HTTPS URLs controlled by the merchant. Prevent open-redirect abuse in the merchant's own handler.
6. Reconcile completed requests against an authoritative transaction source. Do not equate redirect success with provider settlement.
7. Keep production credentials and routes isolated from sandbox credentials and routes.
8. Test expired token, invalid credential, wrong environment, invalid currency, invalid amount, reused checkout request and customer cancellation.

## 9. Contract boundary

This guide records the fields explicitly validated by the current controllers. It does not invent a complete field-level success/error schema beyond what the QRPay Response helper returns. Before external publication, add controller-level contract tests and a versioned OpenAPI definition generated/maintained against these routes.
