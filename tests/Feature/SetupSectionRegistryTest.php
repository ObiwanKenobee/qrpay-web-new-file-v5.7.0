<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\Admin\SetupSectionsController;
use ReflectionClass;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class SetupSectionRegistryTest extends TestCase
{
    public function test_controller_dispatches_a_supported_section_action_to_the_legacy_handler(): void
    {
        $controller = $this->controllerWithoutConstructor();

        $this->assertSame('authView', $controller->section('auth-section', 'view'));
        $this->assertSame('bannerUpdate', $controller->section('banner', 'update'));
        $this->assertSame('faqItemStore', $controller->section('faq-section', 'itemStore'));
    }

    public function test_controller_returns_not_found_for_an_unknown_section_slug(): void
    {
        $this->withoutExceptionHandling();

        $this->expectException(NotFoundHttpException::class);

        $this->controllerWithoutConstructor()->section('unknown-section', 'view');
    }

    public function test_controller_returns_not_found_for_an_unsupported_section_action(): void
    {
        $this->withoutExceptionHandling();

        $this->expectException(NotFoundHttpException::class);

        $this->controllerWithoutConstructor()->section('category', 'itemStore');
    }

    /**
     * The section resolver itself does not depend on the controller's eager
     * language query. Bypass that unrelated constructor work so this test
     * isolates dispatch and its HTTP not-found contract.
     */
    private function controllerWithoutConstructor(): SetupSectionsController
    {
        $reflection = new ReflectionClass(SetupSectionsController::class);

        /** @var SetupSectionsController $controller */
        $controller = $reflection->newInstanceWithoutConstructor();

        return $controller;
    }
}
