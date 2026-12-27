<?php

namespace Tests\Feature;

use App\Constants\GlobalConst;
use App\Constants\PaymentGatewayConst;
use App\Models\Merchants\DeveloperApiCredential;
use App\Models\Merchants\Merchant;
use App\Models\Merchants\PaymentOrderRequest;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class QrPayDeveloperApiContractTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped(
                'QRPay credential endpoint contracts require MySQL because the current controller uses MySQL BINARY comparisons.'
            );
        }

        // Exercise the routed controllers and persistence, not unrelated
        // maintenance, session or rate-limit middleware.
        $this->withoutMiddleware();
        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        if (DB::connection()->transactionLevel() > 0) {
            DB::rollBack();
        }

        parent::tearDown();
    }

    public function test_sandbox_token_is_issued_for_matching_credentials_and_persisted_for_ten_minutes(): void
    {
        $credential = $this->makeCredential();

        $response = $this->postJson('/pay/sandbox/api/v1/authentication/token', [
            'client_id' => $credential->client_id,
            'secret_id' => $credential->client_secret,
        ]);

        $response->assertOk()
            ->assertJsonPath('type', 'success')
            ->assertJsonPath('data.expire_time', 600);

        $accessToken = $response->json('data.access_token');

        $this->assertIsString($accessToken);
        $this->assertNotSame('', $accessToken);
        $this->assertStringNotContainsString($credential->client_secret, $response->getContent());

        $request = PaymentOrderRequest::query()
            ->where('access_token', $accessToken)
            ->firstOrFail();

        $this->assertSame($credential->getKey(), (int) $request->credential_id);
        $this->assertSame($credential->merchant_id, (int) $request->merchant_id);
        $this->assertSame(GlobalConst::USER, $request->request_user_type);
        $this->assertSame(PaymentGatewayConst::CREATED, $request->status);
        $this->assertNotSame('', $request->token);
        $this->assertNotSame('', $request->trx_id);
    }

    public function test_sandbox_credentials_are_rejected_by_the_production_token_endpoint(): void
    {
        $credential = $this->makeCredential(PaymentGatewayConst::ENV_SANDBOX);

        $response = $this->postJson('/pay/api/v1/authentication/token', [
            'client_id' => $credential->client_id,
            'secret_id' => $credential->client_secret,
        ]);

        $response->assertBadRequest()
            ->assertJsonPath('type', 'error');

        $this->assertSame(
            0,
            PaymentOrderRequest::query()->where('credential_id', $credential->getKey())->count()
        );
    }

    public function test_client_credentials_are_compared_case_sensitively(): void
    {
        $credential = $this->makeCredential(
            PaymentGatewayConst::ENV_SANDBOX,
            'CliEnt-CaseSensitive',
            'Secret-CaseSensitive'
        );

        $response = $this->postJson('/pay/sandbox/api/v1/authentication/token', [
            'client_id' => strtoupper($credential->client_id),
            'secret_id' => $credential->client_secret,
        ]);

        $response->assertBadRequest()
            ->assertJsonPath('type', 'error');

        $this->assertSame(
            0,
            PaymentOrderRequest::query()->where('credential_id', $credential->getKey())->count()
        );
    }

    public function test_payment_create_requires_a_bearer_access_token(): void
    {
        $this->postJson('/pay/sandbox/api/v1/payment/create', [])
            ->assertForbidden()
            ->assertJsonPath('type', 'error');
    }

    public function test_valid_sandbox_token_creates_a_hosted_checkout_request_without_settling_funds(): void
    {
        $credential = $this->makeCredential();
        $accessToken = $this->issueSandboxToken($credential);
        $this->makeCurrency();

        $response = $this->postJson('/pay/sandbox/api/v1/payment/create', [
            'custom' => 'ORDER-CONTRACT-001',
            'amount' => '1250.00',
            'currency' => 'KES',
            'return_url' => 'https://merchant.example.test/payments/return',
            'cancel_url' => 'https://merchant.example.test/payments/cancel',
        ], [
            'Authorization' => 'Bearer ' . $accessToken,
        ]);

        $response->assertOk()
            ->assertJsonPath('type', 'success');

        $checkoutToken = $response->json('data.token');
        $paymentUrl = $response->json('data.payment_url');

        $this->assertIsString($checkoutToken);
        $this->assertNotSame('', $checkoutToken);
        $this->assertIsString($paymentUrl);
        $this->assertStringContainsString(
            '/pay/sandbox/v1/user/authentication/form/' . $checkoutToken,
            $paymentUrl
        );

        $request = PaymentOrderRequest::query()
            ->where('access_token', $accessToken)
            ->firstOrFail();

        $this->assertSame($credential->getKey(), (int) $request->credential_id);
        $this->assertSame('1250.00000000', (string) $request->amount);
        $this->assertSame('KES', $request->currency);
        $this->assertSame('ORDER-CONTRACT-001', $request->data->custom);
        $this->assertSame(
            'https://merchant.example.test/payments/return',
            $request->data->return_url
        );
        $this->assertSame(
            'https://merchant.example.test/payments/cancel',
            $request->data->cancel_url
        );

        // This endpoint creates a checkout request. It does not debit a wallet,
        // mark the order as paid or prove external provider settlement.
        $this->assertSame(PaymentGatewayConst::CREATED, $request->status);
    }

    public function test_payment_create_rejects_an_expired_access_token_and_marks_it_expired(): void
    {
        $credential = $this->makeCredential();
        $accessToken = $this->issueSandboxToken($credential);

        DB::table('payment_order_requests')
            ->where('access_token', $accessToken)
            ->update(['created_at' => now()->subSeconds(601)]);

        $response = $this->postJson('/pay/sandbox/api/v1/payment/create', [
            'amount' => '100.00',
            'currency' => 'KES',
            'return_url' => 'https://merchant.example.test/return',
            'cancel_url' => 'https://merchant.example.test/cancel',
        ], [
            'Authorization' => 'Bearer ' . $accessToken,
        ]);

        $response->assertUnauthorized()
            ->assertJsonPath('type', 'error');

        $request = PaymentOrderRequest::query()
            ->where('access_token', $accessToken)
            ->firstOrFail();

        $this->assertSame(PaymentGatewayConst::EXPIRED, $request->status);
    }

    public function test_payment_create_rejects_a_non_positive_amount_without_mutating_the_request(): void
    {
        $credential = $this->makeCredential();
        $accessToken = $this->issueSandboxToken($credential);
        $this->makeCurrency();

        $response = $this->postJson('/pay/sandbox/api/v1/payment/create', [
            'amount' => '0.00',
            'currency' => 'KES',
            'return_url' => 'https://merchant.example.test/return',
            'cancel_url' => 'https://merchant.example.test/cancel',
        ], [
            'Authorization' => 'Bearer ' . $accessToken,
        ]);

        $response->assertBadRequest()
            ->assertJsonPath('type', 'error');

        $request = PaymentOrderRequest::query()
            ->where('access_token', $accessToken)
            ->firstOrFail();

        $this->assertSame('0.00000000', (string) $request->amount);
        $this->assertNull($request->currency);
    }

    public function test_sandbox_access_token_cannot_create_a_production_payment_request(): void
    {
        $credential = $this->makeCredential(PaymentGatewayConst::ENV_SANDBOX);
        $accessToken = $this->issueSandboxToken($credential);
        $this->makeCurrency();

        $response = $this->postJson('/pay/api/v1/payment/create', [
            'amount' => '100.00',
            'currency' => 'KES',
            'return_url' => 'https://merchant.example.test/return',
            'cancel_url' => 'https://merchant.example.test/cancel',
        ], [
            'Authorization' => 'Bearer ' . $accessToken,
        ]);

        $response->assertBadRequest()
            ->assertJsonPath('type', 'error');

        $request = PaymentOrderRequest::query()
            ->where('access_token', $accessToken)
            ->firstOrFail();

        $this->assertNull($request->currency);
        $this->assertSame('0.00000000', (string) $request->amount);
    }

    private function makeCredential(
        string $mode = PaymentGatewayConst::ENV_SANDBOX,
        string $clientId = 'qrpay-contract-client',
        string $clientSecret = 'qrpay-contract-secret'
    ): DeveloperApiCredential {
        $merchant = Merchant::query()->create([
            'firstname' => 'QRPay',
            'lastname' => 'Contract',
            'username' => 'qrpay-contract-merchant',
            'email' => 'qrpay-contract-merchant@example.test',
            'password' => bcrypt('not-a-real-password'),
            'status' => true,
            'email_verified' => true,
            'sms_verified' => true,
        ]);

        return DeveloperApiCredential::query()->create([
            'merchant_id' => $merchant->getKey(),
            'name' => 'Endpoint contract fixture',
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'mode' => $mode,
            'status' => true,
        ]);
    }

    private function issueSandboxToken(DeveloperApiCredential $credential): string
    {
        $response = $this->postJson('/pay/sandbox/api/v1/authentication/token', [
            'client_id' => $credential->client_id,
            'secret_id' => $credential->client_secret,
        ]);

        $response->assertOk();

        $accessToken = $response->json('data.access_token');

        $this->assertIsString($accessToken);
        $this->assertNotSame('', $accessToken);

        return $accessToken;
    }

    private function makeCurrency(): void
    {
        $adminId = DB::table('admins')->insertGetId([
            'firstname' => 'QRPay',
            'lastname' => 'Contract',
            'username' => 'qrpay-contract-admin',
            'email' => 'qrpay-contract-admin@example.test',
            'password' => bcrypt('not-a-real-password'),
        ]);

        DB::table('currencies')->insert([
            'admin_id' => $adminId,
            'country' => 'Kenya',
            'name' => 'Kenyan Shilling',
            'code' => 'KES',
            'symbol' => 'KSh',
            'type' => 'FIAT',
            'rate' => 1,
            'sender' => true,
            'receiver' => true,
            'default' => true,
            'status' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
