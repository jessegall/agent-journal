<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Dialogs;

use App\Http\Data\DialogReferenceData;
use Domain\Projects\Http\Dialogs\CloneRepositoryDialog;
use Domain\Projects\Models\Project;
use Domain\Projects\Tests\Support\SeedsLinks;
use Domain\Projects\Tests\Support\SeedsStorage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CloneRepositoryDialog::class)]
final class CloneRepositoryDialogTest extends EngineTestCase
{
    use SeedsLinks;
    use SeedsStorage;

    public function test_the_branches_of_the_repository_are_offered_and_its_default_branch_is_chosen(): void
    {
        $docker = $this->agentsDocker();
        $docker->output = "main\nversion-6\n";

        $notice = trans_choice('projects.clone_repository_dialog.notice', 0, [
            'repository' => 'example.com/someone/journal',
        ]);

        $this->assertDialogOf($this->linkedProject(), fn (AssertableInertia $page) => $page
            ->where('dialog.title', __('projects.actions.clone'))
            ->where('dialog.description', $notice)
            ->where('dialog.fields.0.name', 'branch')
            ->where('dialog.fields.0.value', 'main')
            ->where('dialog.fields.0.hint', null)
            ->where('dialog.fields.0.options.1.value', 'version-6')
            ->where('dialog.url', str_contains(?, 'CloneProjectRepositoryCommand')));

        $start = $docker->startedContainers[0];

        $this->assertSame('https://example.com/someone/journal.git', $start->environment->valueOf('REMOTE')->get());
    }

    public function test_a_repository_that_cannot_be_read_says_so(): void
    {
        $this->agentsDocker()->exitCode = 128;

        $this->assertDialogOf($this->linkedProject(), fn (AssertableInertia $page) => $page
            ->where('dialog.fields.0.options', [])
            ->where('dialog.fields.0.hint', __('projects.clone_repository_dialog.unreadable')));
    }

    /**
     * Opens the dialog on the page of the project and checks it.
     */
    private function assertDialogOf(Project $project, callable $assertions): void
    {
        $dialog = DialogReferenceData::forRecord(CloneRepositoryDialog::class, $project->id);

        $this->assertDialog(route('projects.show', $project->id), $dialog, $assertions(...));
    }

    /**
     * A project whose folder on a machine is linked and has a remote.
     */
    private function linkedProject(): Project
    {
        [$project, $code] = $this->waitingProjectWithoutFolder($this->actor());

        $this->sendReport($project, $code);

        return $project;
    }
}
