<?php

declare(strict_types=1);

namespace Tests\Http\Spotlight;

use App\Http\Spotlight\Enums\SpotlightType;
use App\Http\Spotlight\Sources\JournalMenuSpotlight;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(JournalMenuSpotlight::class)]
final class JournalMenuSpotlightTest extends EngineTestCase
{
    public function test_what_the_menu_of_the_journal_does_is_a_line_each(): void
    {
        $this->actor();

        $lines = $this->app->make(JournalMenuSpotlight::class)->items();

        $this->assertNotEmpty($lines);

        foreach ($lines as $line) {
            $this->assertSame(SpotlightType::Action, $line->type);
        }

        $this->assertNotEmpty(array_merge(...array_column($lines, 'words')));
    }
}
