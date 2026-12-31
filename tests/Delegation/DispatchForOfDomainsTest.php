<?php

declare(strict_types=1);

namespace Tests\Delegation;

use App\Drivers\Codex\CodexAccountProvider;
use App\Engine\Options\Some;
use Domain\Delegation\Commands\DispatchFor\DispatchForCommand;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Terminals\Tests\Concerns\DispatchesLocalAgents;
use Domain\TestExtension\Jobs\DispatchWork;
use Illuminate\Contracts\Bus\Dispatcher;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DispatchForCommand::class)]
final class DispatchForOfDomainsTest extends EngineTestCase
{
    use DispatchesLocalAgents;

    public function test_an_extension_names_a_commit_for_a_child_of_an_agent_on_a_users_machine(): void
    {
        $parent = $this->startedParent();
        $commit = str_repeat('c', 40);

        $profile = $this->dispatch(new CreateProfileCommand(CreateProfileData::new(
            name: 'Critic',
            driver: new CodexAccountProvider(),
            model: 'gpt-6-luna',
            brief: 'Judge it.',
            effort: 'low',
            access: ProfileAccessData::from(['tools' => ['read']]),
        )));

        $job = new DispatchWork($parent->agent_actor_id, $profile->id, 'at-commit', commit: new Some($commit));

        $this->current()->withoutActor(fn () => $this->app->make(Dispatcher::class)->dispatchSync($job));

        [$start] = $this->startsOf($parent);

        $this->assertSame($commit, $start->startCommit->getOrElse(''));
        $this->assertDatabaseCount('project_checkouts', 0);
    }
}
