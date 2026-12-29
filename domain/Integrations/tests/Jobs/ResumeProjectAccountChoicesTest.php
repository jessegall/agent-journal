<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Jobs;

use Domain\Integrations\Commands\ChooseProjectGithubAccount\ChooseProjectGithubAccountCommand;
use Domain\Integrations\Jobs\ChooseAccountForProject;
use Domain\Integrations\Jobs\ResumeProjectAccountChoices;
use Domain\Integrations\Tests\Support\SeedsIntegrations;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ResumeProjectAccountChoices::class)]
final class ResumeProjectAccountChoicesTest extends EngineTestCase
{
    use SeedsIntegrations;

    public function test_a_lost_choice_is_resumed_without_a_web_request(): void
    {
        $projectId = $this->failedImport()->projectId->get();
        $account = $this->namedAccount($this->current()->actor(), 'Second', 'second-token');
        $this->dispatch(new ChooseProjectGithubAccountCommand($account->id, $projectId));
        Bus::fake();
        $this->travel(6)->minutes();
        $asked = Http::recorded()->count();

        $this->app->call([new ResumeProjectAccountChoices(), 'handle']);

        Http::assertSentCount($asked);
        Bus::assertDispatched(ChooseAccountForProject::class, fn ($job): bool => $job->accountId === $account->id);
        $job = Bus::dispatched(ChooseAccountForProject::class)->sole();
        $this->app->call([$job, 'handle']);
        $this->assertDatabaseHas('project_github_accounts', ['project_id' => $projectId, 'account_id' => $account->id]);
    }
}
