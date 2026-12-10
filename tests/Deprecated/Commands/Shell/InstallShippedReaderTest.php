<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Projects\Dtos\ProjectSelection;
use App\Shell\Commands\InstallShippedReader\InstallShippedReaderCommand;
use App\Shell\Enums\ProposalStatus;
use App\Shell\Models\RuleProposal;
use App\Shell\Rules\ShippedReaderCatalogue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * The owner installs a reader Core ships: its rule is approved with the reader proven on the stored samples, and a
 * second install of the same reader changes nothing.
 */
#[TestsCommand(InstallShippedReaderCommand::class)]
final class InstallShippedReaderTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_shipped_reader_is_approved_once(): void
    {
        $reader = new ShippedReaderCatalogue()->all()[0];
        $this->journal->owner();
        $this->localProject();

        $installed = $this->journal->asOwner(new InstallShippedReaderCommand($reader, base_path(), projectSelectionKey: ProjectSelection::all()->key()))->get();
        $again = $this->journal->asOwner(new InstallShippedReaderCommand($reader, base_path(), projectSelectionKey: ProjectSelection::all()->key()))->get();

        $this->assertSame([true, false], [$installed, $again]);
        $this->assertSame(ProposalStatus::Approved, RuleProposal::query()->sole()->status);
    }
}
