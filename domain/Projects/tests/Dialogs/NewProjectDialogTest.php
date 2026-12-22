<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Dialogs;

use App\Engine\Docker\Contracts\DockerService;
use App\Http\Data\DialogReferenceData;
use Domain\Projects\Http\Dialogs\AddProjectDialog;
use Domain\Projects\Http\Dialogs\NewProjectDialog;
use Domain\Projects\Http\Dialogs\ProjectAddedDialog;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Drivers\SeenDocker;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(NewProjectDialog::class)]
final class NewProjectDialogTest extends EngineTestCase
{
    private const string REMOTE = 'https://github.com/octo-test/atlas.git';

    public function test_the_dialog_step_asks_a_name_and_posts_it_to_create_the_project(): void
    {
        $this->actor();

        $this->assertDialog(route('projects.index'), DialogReferenceData::to(
            NewProjectDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where('dialog.layout.title', __('projects.pages.setups.new.title'))
            ->where('dialog.layout.primary.label', __('projects.pages.setups.new.create_label'))
            ->where('dialog.form.nameLabel', __('projects.pages.setups.new.name_label'))
            ->where('dialog.createHref', route('projects.new.store'))
            ->where(
                'dialog.createdStep.dialog.key', DialogReferenceData::to(ProjectAddedDialog::class)->key,
            )
            ->where('dialog.step.path', 'components/setups/NewProjectStep')
            ->missing('dialog.remoteBranches')
            ->etc());
    }

    public function test_the_branches_of_the_remote_typed_are_read_alone_default_first(): void
    {
        $this->actor();

        $docker = $this->docker();
        $docker->output = "version-6\nmain\n";

        $this->assertDialog(route('projects.index'), DialogReferenceData::to(
            NewProjectDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where('dialog.remoteBranches.remote', self::REMOTE)
            ->where('dialog.remoteBranches.branches', ['version-6', 'main'])
            ->where('dialog.remoteBranches.failure', null)
            ->missing('dialog.layout'), ['remote' => self::REMOTE], 'remoteBranches');

        $start = $docker->startedContainers[0];

        $this->assertSame('branches', $start->environment->valueOf('MODE')->get());
        $this->assertSame(self::REMOTE, $start->environment->valueOf('REMOTE')->get());
    }

    public function test_a_remote_whose_branches_cannot_be_read_says_so(): void
    {
        $this->actor();

        $this->docker()->exitCode = 128;

        $this->assertDialog(route('projects.index'), DialogReferenceData::to(
            NewProjectDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where('dialog.remoteBranches.branches', [])
            ->where('dialog.remoteBranches.failure', __('projects.pages.setups.new.branches_failure'))
            ->etc(), ['remote' => self::REMOTE], 'remoteBranches');
    }

    public function test_the_add_project_dialog_and_new_chat_offer_a_new_project(): void
    {
        $this->actor();

        $this->assertDialog(route('projects.index'), DialogReferenceData::to(
            AddProjectDialog::class,
        ), fn (AssertableInertia $page) => $page
            ->where(
                'dialog.choice.layout.options',
                fn (Collection $options): bool => $options->contains(
                    'dialog.key',
                    DialogReferenceData::to(NewProjectDialog::class)->key,
                ),
            )
            ->etc());

        $this->get(route('chats.new'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where(
                'form.projects',
                fn (Collection $choices): bool => $choices->contains(
                    'option.dialog.key',
                    DialogReferenceData::to(NewProjectDialog::class)->key,
                ),
            )
            ->etc());
    }

    /**
     * The agents' Docker, which reads the remote's branches.
     */
    private function docker(): SeenDocker
    {
        $docker = new SeenDocker();

        $this->app->instance(DockerService::class, $docker);

        return $docker;
    }
}
