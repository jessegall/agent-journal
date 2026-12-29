<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Options\Some;
use App\Engine\SignIns\Dto\SignIn;
use App\Engine\SignIns\Dto\SignInDetails;
use App\Http\Data\DialogReferenceData;
use Domain\Integrations\Commands\ConnectGitServer\ConnectGitServerCommand;
use Domain\Integrations\Jobs\ReadFromProvider;
use Domain\Integrations\Services\GitlabVersionControl;
use Domain\Integrations\Support\ServerRepositoryList;
use Domain\Projects\Http\Dialogs\NewProjectDialog;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ServerRepositoryList::class)]
final class ServerRepositoryListTest extends EngineTestCase
{
    use PlaysGitlab;
    use SeedsIntegrations;

    public function test_a_user_chooses_from_what_their_own_account_reads(): void
    {
        $this->fakeSecrets();

        $this->playGitlab();

        $ada = $this->actor();

        $this->gitlabAccount($ada);

        $list = $this->app->make(ServerRepositoryList::class);

        $this->assertSame(
            ['https://gitlab.com/ada/Garden.git', 'https://gitlab.com/acme/web/site.git'],
            array_column($list->repositoriesFor($ada)->choices, 'value'),
        );

        $this->assertSame([], $list->repositoriesFor($this->newActor())->choices);
    }

    public function test_an_account_that_cannot_list_its_own_hides_nothing_of_the_others(): void
    {
        $this->fakeSecrets();

        $this->playGitlab();

        $ada = $this->actor();

        $this->gitlabAccount($ada);

        $details = new SignInDetails(new Some(self::GITLAB_USER), new Some('git.example.com'));
        $signIn = new SignIn(self::GITLAB_KEY, $details);

        $this->asActor($ada, fn () => $this->dispatch(new ConnectGitServerCommand($signIn, GitlabVersionControl::KEY)));

        $found = $this->app->make(ServerRepositoryList::class)->repositoriesFor($ada);

        $this->assertCount(2, $found->choices);
        $this->assertTrue($found->failure->isDefined());
    }

    public function test_a_list_still_read_says_so_and_names_what_it_is_read_again_after(): void
    {
        $this->fakeSecrets();

        $this->playGitlab();

        $ada = $this->actor();

        $this->gitlabAccount($ada);

        Queue::fake([ReadFromProvider::class]);

        $list = $this->app->make(ServerRepositoryList::class);
        $found = $list->repositoriesFor($ada);

        $this->assertTrue($found->loading->isDefined());
        $this->assertTrue($found->failure->isEmpty());
        $this->assertNotSame([], $list->eventsFor($ada));
    }

    public function test_the_step_of_a_new_project_offers_them_once_it_asks(): void
    {
        $this->fakeSecrets();
        $this->playGitlab();
        $this->gitlabAccount($this->actor());

        $step = DialogReferenceData::to(NewProjectDialog::class);

        $this->assertDialog(
            route('projects.index'),
            $step,
            static fn (AssertableInertia $page) => $page
                ->where('dialog.repositoryChoices.choices.0.label', 'gitlab.com/ada/Garden')
                ->where('dialog.repositoryChoices.failure', null)
                ->etc(),
            [],
            'repositoryChoices',
        );

        $this->assertDialog(
            route('projects.index'),
            $step,
            static fn (AssertableInertia $page) => $page->missing('dialog.repositoryChoices')->etc(),
        );
    }
}
