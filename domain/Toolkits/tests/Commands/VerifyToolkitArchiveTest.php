<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Toolkits\Archives\Dto\ArchiveMember;
use Domain\Toolkits\Commands\VerifyToolkitArchive\VerifyToolkitArchiveCommand;
use Domain\Toolkits\Enums\ArchiveStatus;
use Domain\Toolkits\Exceptions\ArchiveRefused;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\VerifiesArchives;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(VerifyToolkitArchiveCommand::class)]
final class VerifyToolkitArchiveTest extends EngineTestCase
{
    use SeedsToolkitEntries;
    use VerifiesArchives;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
    }

    public function test_a_good_archive_is_checked_with_the_digest_of_each_program(): void
    {
        $program = $this->program('linux/arm64');

        $zip = $this->zipArchiveOf([
            'duckdb' => $program,
            'LICENSE' => 'Free.',
        ]);

        $servedArchive = $this->servedArchive($zip);

        $archive = $this->checkedArchive($servedArchive);

        $this->assertTrue($archive->status->is(ArchiveStatus::Checked));
        $this->assertSame(hash('sha256', $program), $archive->programList()[0]->sha256->get());
    }

    public function test_a_program_that_is_not_in_the_archive_is_named_with_what_is(): void
    {
        $archive = $this->checkedArchive($this->servedArchive($this->zipArchiveOf(['bin/duckdb' => 'four'])));

        $this->assertTrue($archive->status->is(ArchiveStatus::Refused));

        $this->assertSame(
            ArchiveRefused::missing('duckdb', [new ArchiveMember('bin/duckdb', 4)])->getMessage(),
            $archive->problem->get(),
        );
    }

    public function test_a_program_for_another_processor_is_refused(): void
    {
        $archive = $this->checkedArchive($this->servedArchive($this->zipArchiveOf([
            'duckdb' => $this->program('linux/amd64'),
        ])));

        $this->assertSame(
            ArchiveRefused::architecture('duckdb', 'linux/arm64')->getMessage(),
            $archive->problem->get(),
        );
    }

    public function test_a_command_another_tool_gives_already_is_refused_before_anything_is_fetched(): void
    {
        $this->seedSearch();

        $data = $this->servedArchive($this->zipArchiveOf(['duckdb' => 'four']), [
            'programs' => [
                [
                    'member' => 'duckdb',
                    'command' => 'rg',
                    'arguments' => '',
                ],
            ],
        ]);

        $this->expectException(ToolkitRefused::class);

        $this->dispatch(new VerifyToolkitArchiveCommand($data));
    }

    public function test_an_archive_belongs_to_who_had_it_checked(): void
    {
        $zip = $this->zipArchiveOf(['duckdb' => $this->program('linux/arm64')]);
        $first = $this->checkedArchive($this->servedArchive($zip));
        $other = $this->actor();
        $second = $this->checkedArchive($this->servedArchive($zip));

        $this->assertNotSame($first->actor_id, $second->actor_id);
        $this->assertSame($other->actorId(), $second->actor_id);
    }
}
