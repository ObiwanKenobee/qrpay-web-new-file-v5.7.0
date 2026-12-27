<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ApiRouteContractTest extends TestCase
{
    public function test_public_scan_resolver_remains_versioned_read_only_and_throttled(): void
    {
        $route = Route::getRoutes()->getByName('sanctum.scan.resolve');

        $this->assertNotNull($route);
        $this->assertSame('api/sanctum/v1/scan/{reference}', $route->uri());
        $this->assertContains('GET', $route->methods());
        $this->assertNotContains('POST', $route->methods());
        $this->assertStringEndsWith(
            'Sanctum\ScanReferenceController@show',
            $route->getActionName()
        );
        $this->assertContains('throttle:30,1', $route->middleware());

        foreach (['auth.api', 'merchant.api', 'agent.api'] as $guard) {
            $this->assertNotContains($guard, $route->middleware());
        }
    }

    public function test_application_login_routes_keep_role_specific_controllers_and_unprotected_login_boundary(): void
    {
        $contracts = [
            [
                'api/user/login',
                'App\Http\Controllers\Api\User\Auth\LoginController@login',
                'auth.api',
            ],
            [
                'merchant-api/merchant/login',
                'App\Http\Controllers\Api\Merchant\Auth\LoginController@login',
                'merchant.api',
            ],
            [
                'agent-api/agent/login',
                'App\Http\Controllers\Api\Agent\Auth\LoginController@login',
                'agent.api',
            ],
        ];

        foreach ($contracts as [$uri, $action, $ownGuard]) {
            $route = $this->findRoute($uri, 'POST');

            $this->assertNotNull($route, "Missing login route {$uri}.");
            $this->assertSame($action, $route->getActionName());

            foreach (['auth.api', 'merchant.api', 'agent.api'] as $guard) {
                $this->assertNotContains(
                    $guard,
                    $route->middleware(),
                    "Login route {$uri} must not require an already-issued {$guard} token."
                );
            }

            $this->assertNotContains($ownGuard, $route->middleware());
        }
    }

    public function test_protected_application_dashboards_keep_their_own_actor_guards(): void
    {
        $contracts = [
            'api/user/dashboard' => [
                'auth.api',
                'CheckStatusApiUser',
                'user.google.two.factor.api',
            ],
            'merchant-api/merchant/dashboard' => [
                'merchant.api',
                'CheckStatusApiMerchant',
                'merchant.google.two.factor.api',
            ],
            'agent-api/agent/dashboard' => [
                'agent.api',
                'CheckStatusApiAgent',
                'agent.google.two.factor.api',
            ],
        ];

        foreach ($contracts as $uri => $requiredMiddleware) {
            $route = $this->findRoute($uri, 'GET');

            $this->assertNotNull($route, "Missing dashboard route {$uri}.");

            foreach ($requiredMiddleware as $middleware) {
                $this->assertContains(
                    $middleware,
                    $route->middleware(),
                    "Dashboard route {$uri} must retain {$middleware}."
                );
            }
        }

        $actorGuards = ['auth.api', 'merchant.api', 'agent.api'];

        foreach ($contracts as $uri => $requiredMiddleware) {
            $route = $this->findRoute($uri, 'GET');
            $expectedGuard = $requiredMiddleware[0];

            foreach ($actorGuards as $guard) {
                if ($guard !== $expectedGuard) {
                    $this->assertNotContains(
                        $guard,
                        $route->middleware(),
                        "Dashboard route {$uri} must not accept another actor's API guard."
                    );
                }
            }
        }
    }

    public function test_qrpay_developer_endpoints_keep_their_dedicated_v1_routes(): void
    {
        $contracts = [
            'pay/sandbox/api/v1/authentication/token' => 'AuthenticationController@generateToken',
            'pay/api/v1/authentication/token' => 'AuthenticationController@generateToken',
            'pay/sandbox/api/v1/payment/create' => 'PaymentController@paymentCreate',
            'pay/api/v1/payment/create' => 'PaymentController@paymentCreate',
        ];

        foreach ($contracts as $uri => $actionSuffix) {
            $route = $this->findRoute($uri, 'POST');

            $this->assertNotNull($route, "Missing QRPay developer endpoint {$uri}.");
            $this->assertStringEndsWith($actionSuffix, $route->getActionName());
            $this->assertContains('api', $route->middleware());

            foreach (['auth.api', 'merchant.api', 'agent.api'] as $applicationGuard) {
                $this->assertNotContains(
                    $applicationGuard,
                    $route->middleware(),
                    "QRPay developer endpoint {$uri} must use its own credential flow."
                );
            }
        }
    }

    public function test_admin_sanctum_json_operations_remain_inside_the_admin_session_security_group(): void
    {
        $routeNames = [
            'admin.sanctum.exchanges.settlement.transition',
            'admin.sanctum.evidence.review',
            'admin.sanctum.identity-checks.store',
        ];

        foreach ($routeNames as $name) {
            $route = Route::getRoutes()->getByName($name);

            $this->assertNotNull($route, "Missing admin Sanctum route {$name}.");

            foreach (['web', 'auth:admin', 'admin.role.guard', 'admin.google.two.factor'] as $middleware) {
                $this->assertContains(
                    $middleware,
                    $route->middleware(),
                    "Admin route {$name} must retain {$middleware}."
                );
            }
        }
    }

    private function findRoute(string $uri, string $method): ?\Illuminate\Routing\Route
    {
        foreach (Route::getRoutes() as $route) {
            if ($route->uri() === $uri && in_array($method, $route->methods(), true)) {
                return $route;
            }
        }

        return null;
    }
}
