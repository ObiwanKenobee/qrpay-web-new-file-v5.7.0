<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Explicit allowlist for the legacy admin site-section dispatcher.
 *
 * Keeping this mapping separate makes the accepted request surface
 * deterministic and independently testable. Values are controller method
 * names retained for backward compatibility with the existing controller.
 */
final class SiteSectionRegistry
{
    private const HANDLERS = [
        'auth-section' => [
            'view' => 'authView',
            'update' => 'authUpdate',
        ],
        'app-section' => [
            'view' => 'appView',
            'update' => 'appUpdate',
        ],
        'agent-app' => [
            'view' => 'agentAppView',
            'update' => 'agentAppUpdate',
        ],
        'merchant-app' => [
            'view' => 'merchantAppView',
            'update' => 'merchantAppUpdate',
        ],
        'banner' => [
            'view' => 'bannerView',
            'update' => 'bannerUpdate',
        ],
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
        'pricing-section' => [
            'view' => 'pricingView',
            'update' => 'pricingUpdate',
        ],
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
        'overview-section' => [
            'view' => 'overviewView',
            'update' => 'overviewUpdate',
        ],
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
        'contact-us-section' => [
            'view' => 'contactView',
            'update' => 'contactUpdate',
        ],
        'footer-section' => [
            'view' => 'footerView',
            'update' => 'footerUpdate',
            'itemStore' => 'footerItemStore',
            'itemUpdate' => 'footerItemUpdate',
            'itemDelete' => 'footerItemDelete',
        ],
        'category' => [
            'view' => 'categoryView',
        ],
        'blog-section' => [
            'view' => 'blogView',
            'update' => 'blogUpdate',
        ],
    ];

    /**
     * Return the allowlisted controller method for a section action.
     *
     * A null result means the slug/action pair is not registered. The HTTP
     * controller owns the not-found response to keep this class framework-free.
     */
    public static function resolve(string $slug, string $action): ?string
    {
        return self::HANDLERS[$slug][$action] ?? null;
    }
}
