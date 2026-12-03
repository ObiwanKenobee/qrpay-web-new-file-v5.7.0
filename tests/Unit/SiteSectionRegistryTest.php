<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Controllers\Admin\SetupSectionsController;
use App\Support\SiteSectionRegistry;
use PHPUnit\Framework\TestCase;

class SiteSectionRegistryTest extends TestCase
{
    /**
     * Expected legacy mapping, independently recorded so tests detect
     * accidental changes to the production allowlist.
     *
     * @var array<string, array<string, string>>
     */
    private const EXPECTED_HANDLERS = [
        'auth-section' => ['view' => 'authView', 'update' => 'authUpdate'],
        'app-section' => ['view' => 'appView', 'update' => 'appUpdate'],
        'agent-app' => ['view' => 'agentAppView', 'update' => 'agentAppUpdate'],
        'merchant-app' => ['view' => 'merchantAppView', 'update' => 'merchantAppUpdate'],
        'banner' => ['view' => 'bannerView', 'update' => 'bannerUpdate'],
        'agent-section' => [
            'view' => 'agentSectionView',
            'update' => 'agentSectionUpdate',
            'itemStore' => 'agentSectionItemStore',
            'itemUpdate' => 'agentSectionItemUpdate',
            'itemDelete' => 'agentSectionItemDelete',
        ],
        'merchant-section' => [
            'view' => 'merchantView',
            'update' => 'merchantUpdate',
            'itemStore' => 'merchantItemStore',
            'itemUpdate' => 'merchantItemUpdate',
            'itemDelete' => 'merchantItemDelete',
        ],
        'developer-introduction' => [
            'view' => 'developerIntroView',
            'update' => 'developerIntroUpdate',
        ],
        'banner-floting' => [
            'view' => 'bannerFlotingView',
            'update' => 'bannerFlotingUpdate',
            'itemStore' => 'bannerFlotingItemStore',
            'itemUpdate' => 'bannerFlotingItemUpdate',
            'itemDelete' => 'bannerFlotingItemDelete',
        ],
        'about-section' => [
            'view' => 'aboutView',
            'update' => 'aboutUpdate',
            'itemStore' => 'aboutItemStore',
            'itemUpdate' => 'aboutItemUpdate',
            'itemDelete' => 'aboutItemDelete',
        ],
        'pricing-section' => ['view' => 'pricingView', 'update' => 'pricingUpdate'],
        'work-section' => [
            'view' => 'workView',
            'update' => 'workUpdate',
            'itemStore' => 'workItemStore',
            'itemUpdate' => 'workItemUpdate',
            'itemDelete' => 'workItemDelete',
        ],
        'security-section' => [
            'view' => 'securityView',
            'update' => 'securityUpdate',
            'itemStore' => 'securityItemStore',
            'itemUpdate' => 'securityItemUpdate',
            'itemDelete' => 'securityItemDelete',
        ],
        'overview-section' => ['view' => 'overviewView', 'update' => 'overviewUpdate'],
        'why-choose-section' => [
            'view' => 'chooseView',
            'update' => 'chooseUpdate',
            'itemStore' => 'chooseItemStore',
            'itemUpdate' => 'chooseItemUpdate',
            'itemDelete' => 'chooseItemDelete',
        ],
        'brand-section' => [
            'view' => 'brandView',
            'update' => 'brandUpdate',
            'itemStore' => 'brandItemStore',
            'itemUpdate' => 'brandItemUpdate',
            'itemDelete' => 'brandItemDelete',
        ],
        'service-section' => [
            'view' => 'serviceView',
            'update' => 'serviceUpdate',
            'itemStore' => 'serviceItemStore',
            'itemUpdate' => 'serviceItemUpdate',
            'itemDelete' => 'serviceItemDelete',
        ],
        'faq-section' => [
            'view' => 'faqView',
            'update' => 'faqUpdate',
            'itemStore' => 'faqItemStore',
            'itemUpdate' => 'faqItemUpdate',
            'itemDelete' => 'faqItemDelete',
        ],
        'developer-faq' => [
            'view' => 'developerFaqView',
            'update' => 'developerFaqUpdate',
            'itemStore' => 'developerFaqItemStore',
            'itemUpdate' => 'developerFaqItemUpdate',
            'itemDelete' => 'developerFaqItemDelete',
        ],
        'testimonials-section' => [
            'view' => 'testimonialView',
            'update' => 'testimonialUpdate',
            'itemStore' => 'testimonialItemStore',
            'itemUpdate' => 'testimonialItemUpdate',
            'itemDelete' => 'testimonialItemDelete',
        ],
        'contact-us-section' => ['view' => 'contactView', 'update' => 'contactUpdate'],
        'footer-section' => [
            'view' => 'footerView',
            'update' => 'footerUpdate',
            'itemStore' => 'footerItemStore',
            'itemUpdate' => 'footerItemUpdate',
            'itemDelete' => 'footerItemDelete',
        ],
        'category' => ['view' => 'categoryView'],
        'blog-section' => ['view' => 'blogView', 'update' => 'blogUpdate'],
    ];

    public function test_every_legacy_section_action_resolves_to_its_existing_controller_method(): void
    {
        $resolved = [];

        foreach (self::EXPECTED_HANDLERS as $slug => $actions) {
            foreach ($actions as $action => $method) {
                $this->assertSame($method, SiteSectionRegistry::resolve($slug, $action));
                $this->assertTrue(
                    method_exists(SetupSectionsController::class, $method),
                    "The registered handler [{$method}] for [{$slug}:{$action}] must exist."
                );

                $resolved[$slug][$action] = $method;
            }
        }

        $this->assertSame(self::EXPECTED_HANDLERS, $resolved);
    }

    public function test_unknown_section_slug_is_not_resolved(): void
    {
        $this->assertNull(SiteSectionRegistry::resolve('unknown-section', 'view'));
    }

    public function test_known_section_with_unsupported_action_is_not_resolved(): void
    {
        $this->assertNull(SiteSectionRegistry::resolve('category', 'itemStore'));
        $this->assertNull(SiteSectionRegistry::resolve('auth-section', 'itemDelete'));
    }
}
