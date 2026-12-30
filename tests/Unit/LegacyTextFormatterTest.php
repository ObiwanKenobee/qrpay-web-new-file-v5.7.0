<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\LegacyTextFormatter;
use PHPUnit\Framework\TestCase;

class LegacyTextFormatterTest extends TestCase
{
    public function test_remove_spaces_removes_ascii_spaces_only(): void
    {
        $this->assertSame(
            "SanctumScan\tProtocol",
            LegacyTextFormatter::removeSpaces("Sanctum Scan\tProtocol")
        );
    }

    public function test_limit_preserves_laravel_truncation_semantics(): void
    {
        $this->assertSame(
            "Sanctum...",
            LegacyTextFormatter::limit("Sanctum Scan", 8)
        );

        $this->assertSame(
            "Sanctum Scan",
            LegacyTextFormatter::limit("Sanctum Scan")
        );
    }

    public function test_initials_concatenates_the_first_character_of_each_word(): void
    {
        $this->assertSame("SSP", LegacyTextFormatter::initials("Sanctum Scan Protocol"));
        $this->assertSame("SS", LegacyTextFormatter::initials(" Sanctum  Scan "));
    }

    public function test_global_helper_functions_remain_compatible(): void
    {
        $this->assertSame("SanctumScan", \remove_spaces("Sanctum Scan"));
        $this->assertSame("Sanctum...", \textLength("Sanctum Scan", 8));
        $this->assertSame("SS", \getFirstChar("Sanctum Scan"));
    }
}
