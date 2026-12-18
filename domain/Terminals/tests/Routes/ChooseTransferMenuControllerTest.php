<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Options\None;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Commands\UpdateProjectTransfer\UpdateProjectTransferCommand;
use Domain\Projects\Data\TransferChangeData;
use Domain\Projects\Data\TransferPreviewData;
use Domain\Projects\Data\UpdateProjectTransferData;
use Domain\Projects\Dto\ListedFolder;
use Domain\Projects\Enums\TransferChangeType;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectTransfer;
use Domain\Projects\Tests\Support\SeedsTransfers;
use Domain\Terminals\Http\Controllers\ChooseTransferMenuController;

#[Tests(ChooseTransferMenuController::class)]
final class ChooseTransferMenuControllerTest extends EngineTestCase
{
    use SeedsTransfers;

    /**
     * The list.
     */
    private const string LIST = "head\tnone\nfile\ttracked\t100644\taaaa\t4\tREADME\nfile\ttracked\t100644\tbbbb\t4\tnotes.md";

    public function test_a_file_chosen_on_the_screen_is_left_out_and_comes_back_when_chosen_again(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $key = $this->linkProject($project);
        $transfer = $this->comparedTransferOf($project);
        $address = "/terminal/menus/v1/transfers/{$transfer->id}";
        $fileKey = $this->withToken($key)->getJson($address)->json('sections.1.items.0.key');

        $without = $this->withToken($key)->postJson($address, [
            'button' => $fileKey,
            'values' => [
                'history' => 'no',
            ],
        ])->assertSuccessful();

        $this->assertSame(['notes.md'], $project->fresh()->getTransfer($transfer->id)->chosenPaths());
        $this->assertSame(trans_choice('terminals.menus.transfer.move.send', 1), $without->json('sections.3.label'));
        $this->assertSame(['unticked', 'ticked'], array_column($without->json('sections.1.items'), 'mark'));

        $this->withToken($key)->postJson($address, [
            'button' => $fileKey,
            'values' => [
                'history' => 'no',
            ],
        ])->assertSuccessful();

        $this->assertEqualsCanonicalizing([
            'README',
            'notes.md',
        ], $project->fresh()->getTransfer($transfer->id)->chosenPaths());
    }

    public function test_the_git_history_goes_along_only_once_it_is_chosen(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $key = $this->linkProject($project);
        $transfer = $this->comparedTransferOf($project);
        $address = "/terminal/menus/v1/transfers/{$transfer->id}";

        $before = $this->withToken($key)->getJson($address)->assertOk();

        $after = $this->withToken($key)->postJson($address, [
            'button' => 'history',
            'values' => $before->json('values'),
        ])->assertSuccessful();

        $this->assertSame('no', $before->json('values.history'));
        $this->assertSame('yes', $after->json('values.history'));
    }

    /**
     * A transfer to send whose comparison found two changed files.
     */
    private function comparedTransferOf(Project $project): ProjectTransfer
    {
        $transfer = $this->transferOf($project, self::LIST);
        $changes = array_map(self::changeOf(...), ['README', 'notes.md']);
        $preview = TransferPreviewData::from(['sending' => $changes, 'getting' => [], 'unsupported' => []]);
        $data = UpdateProjectTransferData::previewed(ListedFolder::fromPrinted(self::LIST), $preview, None::create());

        $this->dispatch(new UpdateProjectTransferCommand($project->id, $transfer->id, $data));

        return $project->fresh()->getTransfer($transfer->id);
    }

    /**
     * A change to a tracked file.
     */
    private static function changeOf(string $path): TransferChangeData
    {
        return TransferChangeData::from([
            'path' => $path,
            'type' => TransferChangeType::Changed,
            'bytes' => 4,
            'isTracked' => true,
            'isModeOnly' => false,
        ]);
    }
}
