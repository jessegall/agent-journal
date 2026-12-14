<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Projects\Enums\TransferDirection;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsTransfers;
use Domain\Terminals\Http\Controllers\ShowTransferMenuController;

#[Tests(ShowTransferMenuController::class)]
final class ShowTransferMenuControllerTest extends EngineTestCase
{
    use SeedsTransfers;

    private const string LIST = "head\tnone\nfile\ttracked\t100644\taaaa\t4\tREADME";

    public function test_a_transfer_being_compared_shows_that_and_is_read_again(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $key = $this->linkProject($project);
        $transfer = $this->transferOf($project, self::LIST);
        $address = "/terminal/menus/v1/transfers/{$transfer->id}";

        $screen = $this->withToken($key)->getJson($address)->assertOk();

        $this->assertSame('progress', $screen->json('sections.1.type'));
        $this->assertSame($address, $screen->json('refreshAddress'));
    }

    public function test_a_compared_transfer_lists_its_files_with_the_button_that_moves_them(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $key = $this->linkProject($project);
        $sending = $this->previewedTransferOf($project, self::LIST, self::LIST);
        $getting = $this->previewedTransferOf($project, self::LIST, self::LIST, TransferDirection::Get);

        $send = $this->withToken($key)->getJson("/terminal/menus/v1/transfers/{$sending->id}")->assertOk();
        $get = $this->withToken($key)->getJson("/terminal/menus/v1/transfers/{$getting->id}")->assertOk();

        $this->assertSame('README', $send->json('sections.1.items.0.label'));
        $this->assertSame(trans_choice('terminals.menus.transfer.move.send', 1), $send->json('sections.3.label'));
        $this->assertSame(trans_choice('terminals.menus.transfer.move.get', 1), $get->json('sections.2.label'));
        $this->assertNull($send->json('refreshAddress'));
    }

    public function test_a_transfer_of_another_project_is_not_found(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $key = $this->linkProject($project);

        $this->withExceptionHandling();

        $this->withToken($key)->getJson('/terminal/menus/v1/transfers/01JTRANSFERAAAAAAAAAAAAAAA')->assertNotFound();

        $this->assertFalse(Project::query()->findOrFail($project->id)->hasTransfers());
    }
}
