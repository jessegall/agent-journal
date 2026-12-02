<?php

declare(strict_types=1);

namespace Domain\Documents\Tests\Machinery\Processes;

use App\Bus\Contracts\CommandClassifier;
use App\CommandRules\Enums\CommandClass;
use Domain\Documents\Tests\TestCase;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\Processes\ClassifiesLines;
use Tests\Support\RefreshHookDatabase;

/**
 * A journal document command that reads a file is classified as both a read and a journal operation.
 */
#[TestsMachinery(CommandClassifier::class)]
final class JournalDocumentRoutesTest extends TestCase
{
    use ClassifiesLines;
    use RefreshHookDatabase;

    public function test_a_file_reading_route_also_reads(): void
    {
        $this->assertSame(
            [CommandClass::Read, CommandClass::JournalOperation],
            $this->classify('journal doc make Title --file notes.md')->requiredClasses()->classes,
        );
    }
}
