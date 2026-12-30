<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\LocalizedContentMapper;
use PHPUnit\Framework\TestCase;

class LocalizedContentMapperTest extends TestCase
{
    public function test_it_maps_fields_and_makes_non_default_locale_rules_nullable(): void
    {
        $mapped = LocalizedContentMapper::map(
            [
                'en_title' => 'Trustworthy exchange',
                'fr_title' => 'Échange fiable',
                'en_meta_description' => 'Evidence-led economic infrastructure',
                'fr_meta_description' => 'Infrastructure économique fondée sur des preuves',
            ],
            [
                ['code' => 'en'],
                ['code' => 'fr'],
            ],
            'en',
            [
                'title' => 'required|string|max:120',
                'meta_description' => 'required|string',
            ]
        );

        $this->assertSame(
            [
                'en_title' => 'required|string|max:120',
                'fr_title' => 'nullable|string|max:120',
                'en_meta_description' => 'required|string',
                'fr_meta_description' => 'nullable|string',
            ],
            $mapped['validation_rules']
        );

        $this->assertSame(
            [
                'en' => [
                    'title' => 'Trustworthy exchange',
                    'meta_description' => 'Evidence-led economic infrastructure',
                ],
                'fr' => [
                    'title' => 'Échange fiable',
                    'meta_description' => 'Infrastructure économique fondée sur des preuves',
                ],
            ],
            $mapped['language_wise_data']
        );
    }

    public function test_it_ignores_unlocalized_unknown_language_and_unlisted_fields(): void
    {
        $mapped = LocalizedContentMapper::map(
            [
                'title' => 'Not localized',
                'de_title' => 'Unconfigured language',
                'en_unlisted' => 'Not in the allowlist',
                'fr_title' => 'Titre',
            ],
            [
                ['code' => 'en'],
                ['code' => 'fr'],
            ],
            'en',
            ['title' => 'required|string']
        );

        $this->assertSame(
            ['fr_title' => 'nullable|string'],
            $mapped['validation_rules']
        );
        $this->assertSame(
            ['fr' => ['title' => 'Titre']],
            $mapped['language_wise_data']
        );
    }

    public function test_it_preserves_the_legacy_required_rule_string_replacement(): void
    {
        $mapped = LocalizedContentMapper::map(
            ['fr_status' => 'draft'],
            [['code' => 'fr']],
            'en',
            ['status' => 'required_if:mode,on|required|string']
        );

        $this->assertSame(
            ['fr_status' => 'nullable_if:mode,on|nullable|string'],
            $mapped['validation_rules']
        );
        $this->assertSame(
            ['fr' => ['status' => 'draft']],
            $mapped['language_wise_data']
        );
    }

    public function test_it_returns_empty_maps_when_no_input_matches_the_localized_fields(): void
    {
        $mapped = LocalizedContentMapper::map(
            ['title' => 'Not localized'],
            [['code' => 'en']],
            'en',
            ['title' => 'required|string']
        );

        $this->assertSame([], $mapped['validation_rules']);
        $this->assertSame([], $mapped['language_wise_data']);
    }
}
