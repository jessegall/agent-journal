<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\Attributes\WritesRecords;
use App\Engine\Testing\EngineTestCase;
use Domain\Toolkits\Commands\ArchiveToolkitEntry\ArchiveToolkitEntryCommand;
use Domain\Toolkits\Data\ToolkitVersionData;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Tests\Support\SeedsToolkitBuilds;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\ToolkitsApi;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

#[Tests(ToolkitsApi::class)]
final class ToolkitTablesTest extends EngineTestCase
{
    use SeedsToolkitBuilds;
    use SeedsToolkitEntries;

    public function test_a_proof_finds_the_choice_it_was_built_from_also_once_the_selection_is_retired(): void
    {
        $selectionId = $this->seedSelection('profile-1', ['search']);

        $this->seedBuild('profile-1', str_repeat('e', 64));

        DB::table('toolkit_selections')->where('id', $selectionId)->update(['retired_at' => now()]);

        $choice = $this->domain(ToolkitsApi::class)->choiceOfProof(str_repeat('e', 64));

        $this->assertTrue($choice->isDefined());
        $this->assertSame('Profile profile-1', $choice->get()->profile_name);
        $this->assertTrue($this->domain(ToolkitsApi::class)->choiceOfProof(str_repeat('f', 64))->isEmpty());
    }

    public function test_an_entry_the_applied_choice_of_a_profile_reaches_cannot_be_archived(): void
    {
        $search = $this->seedSearch();

        $this->seedSelection('profile-1', ['rg-files', 'rg', 'search']);

        try {
            $this->dispatch(new ArchiveToolkitEntryCommand($search->id, ToolkitVersionData::from(['version' => 1])));

            $this->fail('Archiving search was not refused.');
        } catch (ToolkitRefused $refused) {
            $this->assertEquals(ToolkitRefused::inUse(1, ['Profile profile-1']), $refused);
        }

        $this->retireSelections();

        $this->dispatch(new ArchiveToolkitEntryCommand($search->id, ToolkitVersionData::from(['version' => 1])));

        $this->assertTrue(ToolkitEntry::query()->findOrFail($search->id)->archived_at->isDefined());
    }

    public function test_a_profile_has_one_selection_and_a_build_one_record_per_choice_and_target(): void
    {
        $this->seedSelection('profile-1', []);
        $this->seedBuild('profile-1', str_repeat('e', 64));

        $this->assertThrows(
            fn () => DB::transaction(fn (): string => $this->seedSelection('profile-1', [])),
            UniqueConstraintViolationException::class,
        );

        $this->assertThrows(
            fn () => DB::transaction(fn (): string => $this->seedBuild('profile-1', str_repeat('f', 64))),
            UniqueConstraintViolationException::class,
        );
    }

    /**
     * Retires every selection, as a profile that was deleted.
     */
    #[WritesRecords('the table itself is under test, without the commands that keep it')]
    private function retireSelections(): void
    {
        DB::table('toolkit_selections')->update(['retired_at' => now()]);
    }
}
