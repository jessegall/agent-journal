<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Dialogs;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use App\Http\Data\DialogReferenceData;
use Domain\Projects\Http\Dialogs\AddProjectDialog;
use Domain\Projects\Http\Dialogs\TerminalProjectDialog;
use Domain\Projects\Http\Dialogs\CodeProjectDialog;
use Illuminate\Contracts\Routing\UrlGenerator;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\WritesUpdaterReports;

#[TestSubject(AddProjectDialog::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final class AddProjectDialogTest extends EngineTestCase
{
    use WritesUpdaterReports;

    public function test_adding_a_project_is_a_dialog_page_with_a_card_for_each_way(): void
    {
        $this->actor();

        $this->assertDialog(route('projects.index'), DialogReferenceData::to(
            AddProjectDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where('dialog.dialogTitle', __('projects.add_project_dialog.title'))
            ->where('dialog.step.path', 'components/dialog/DialogChoice')
            ->where('dialog.choice.layout.title', __('projects.add_project_dialog.question'))
            ->where('dialog.shownStep', [
                'step' => 1,
                'count' => 3,
            ])
            ->has('dialog.choice.layout.options', 2)
            ->where('dialog.choice.layout.options.0.dialog.key', DialogReferenceData::to(TerminalProjectDialog::class)->key)
            ->where('dialog.choice.layout.options.1.dialog.key', DialogReferenceData::to(CodeProjectDialog::class)->key));
    }

    public function test_the_terminal_is_not_offered_over_the_home_network_as_its_command_cannot_reach_the_journal(): void
    {
        $this->actor();
        $this->openHomeNetworkAt('https://journal.local');
        $this->app->make(UrlGenerator::class)->useOrigin('https://journal.local');

        $this->assertDialog('/projects', DialogReferenceData::to(
            AddProjectDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->has('dialog.choice.layout.options', 1)
            ->where('dialog.choice.layout.options.0.dialog.key', DialogReferenceData::to(CodeProjectDialog::class)->key));
    }
}
