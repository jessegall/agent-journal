<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Toolkits\Commands\ImportToolkitArchive\ImportToolkitArchiveCommand;
use Domain\Toolkits\Enums\ArchiveStatus;
use Domain\Toolkits\Enums\EntryType;
use Domain\Toolkits\Exceptions\ArchiveRefused;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\VerifiesArchives;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ImportToolkitArchiveCommand::class)]
final class ImportToolkitArchiveTest extends EngineTestCase
{
    use SeedsToolkitEntries;
    use VerifiesArchives;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
    }

    public function test_the_programs_become_tools_on_one_install_step(): void
    {
        $archive = $this->checkedArchive($this->servedArchive($this->zipArchiveOf([
            'duckdb' => $this->program('linux/arm64'),
        ])));

        $this->dispatch(new ImportToolkitArchiveCommand($archive->id));

        $this->assertTrue($archive->refresh()->status->is(ArchiveStatus::Saved));

        $tool = ToolkitEntry::query()->available()->forType(EntryType::Tool)->withKeys(['duckdb'])->sole();

        $this->assertSame(['duckdb'], $tool->availablePrograms());
        $this->assertSame(['duckdb-files@1'], array_keys($tool->frozen()->linkedPins()));
        $this->assertTrue(ToolkitEntry::query()->forType(EntryType::Step)->withKeys(['duckdb-files'])->exists());
    }

    public function test_two_programs_of_one_archive_become_two_tools_on_the_same_step(): void
    {
        $data = $this->servedArchive(
            $this->zipArchiveOf([
                'duck' => $this->program('linux/arm64'),
                'quack' => $this->program('linux/arm64'),
            ]),
            [
                'programs' => [
                    [
                        'member' => 'duck',
                        'command' => 'duck',
                        'arguments' => '--version',
                    ],
                    [
                        'member' => 'quack',
                        'command' => 'quack',
                        'arguments' => '--version',
                    ],
                ],
            ],
        );

        $archive = $this->checkedArchive($data);

        $this->dispatch(new ImportToolkitArchiveCommand($archive->id));

        $steps = ToolkitEntry::query()->forType(EntryType::Tool)
            ->withKeys(['duck', 'quack'])
            ->get()
            ->map(static fn (ToolkitEntry $tool): string => array_key_first($tool->frozen()->linkedPins()))
            ->unique();

        $this->assertSame(['duckdb-files@1'], $steps->values()->all());
    }

    public function test_an_archive_is_saved_once(): void
    {
        $archive = $this->checkedArchive($this->servedArchive($this->zipArchiveOf([
            'duckdb' => $this->program('linux/arm64'),
        ])));

        $this->dispatch(new ImportToolkitArchiveCommand($archive->id));
        $this->expectExceptionObject(ArchiveRefused::notChecked());

        $this->dispatch(new ImportToolkitArchiveCommand($archive->id));
    }
}
