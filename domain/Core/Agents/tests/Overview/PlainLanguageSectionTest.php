<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Tests\Overview;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Overview\Contracts\OverviewSection;
use Domain\Core\Agents\Overview\PlainLanguageSection;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Holds that every agent reads how to write before anything else.
 */
#[TestSubject(PlainLanguageSection::class)]
final class PlainLanguageSectionTest extends EngineTestCase
{
    use SeedsAssignments;

    public function test_it_stands_above_every_other_section_and_every_agent_gets_it(): void
    {
        $section = $this->app->make(PlainLanguageSection::class);
        [$parent, $child] = $this->assignedFamily();
        $sections = $this->app->make(Journal::class)->extensions()->implementing(OverviewSection::class);

        $this->assertSame($section->linesFor($parent), $section->linesFor($child));
        $this->assertCount(1, $section->linesFor($child));

        foreach ($sections as $other) {
            if (! $other instanceof PlainLanguageSection) {
                $this->assertGreaterThan($other->priority(), $section->priority(), $other::class);
            }
        }
    }
}
