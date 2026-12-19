<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\ChooseProjectTransfer\ChooseProjectTransferCommand;
use Domain\Projects\Data\ChooseProjectTransferData;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Tests\Support\SeedsTransfers;
use Illuminate\Database\Eloquent\ModelNotFoundException;

#[CommandTest(ChooseProjectTransferCommand::class)]
final class ChooseProjectTransferTest extends EngineTestCase
{
    use SeedsTransfers;

    private const string MACHINE_LIST = "head\tnone\nfile\ttracked\t100644\taaaa\t4\tREADME";

    public function test_a_changed_tracked_file_is_chosen_by_default_and_the_last_one_stays_chosen(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $transfer = $this->previewedTransferOf($project, self::MACHINE_LIST, self::MACHINE_LIST);

        $data = ChooseProjectTransferData::new('README', false);

        $this->assertSame(['README'], $transfer->chosenPaths());
        $this->expectExceptionObject(ProjectRefused::transferNothingChosen());

        $this->dispatch(new ChooseProjectTransferCommand($project->id, $transfer->id, $data));
    }

    public function test_a_transfer_of_another_project_is_not_found(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $transfer = $this->previewedTransferOf($project, self::MACHINE_LIST, self::MACHINE_LIST);
        $stranger = $this->readyProject();

        $this->expectException(ModelNotFoundException::class);

        $this->dispatch(new ChooseProjectTransferCommand(
            $stranger->id,
            $transfer->id,
            ChooseProjectTransferData::new('README', true),
        ));
    }

    public function test_a_file_the_preview_does_not_move_is_refused(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $transfer = $this->previewedTransferOf($project, self::MACHINE_LIST, self::MACHINE_LIST);

        $data = ChooseProjectTransferData::new('.env', true);

        $this->expectExceptionObject(ProjectRefused::transferPathUnknown('.env'));

        $this->dispatch(new ChooseProjectTransferCommand($project->id, $transfer->id, $data));
    }
}
