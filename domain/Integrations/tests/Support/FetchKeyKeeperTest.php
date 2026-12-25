<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\AddRunSubject\AddRunSubjectCommand;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Support\FetchKeyKeeper;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(FetchKeyKeeper::class)]
final class FetchKeyKeeperTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_key_counts_for_the_chats_of_the_turn_and_for_each_that_reaches_it_later(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $run = $this->workInRun($agent, 'work');
        $store = $this->app->make(FetchKeyKeeper::class);
        $key = $store->issueFor($agent->actorId(), new Some($run->asResource()));

        $this->dispatch(new AddRunSubjectCommand($run->id, InboxSubject::of('garden')));

        $caller = $store->callerWith($key)->get();

        $this->assertSame($agent->actorId(), $caller->actorId);
        $this->assertSame([InboxSubject::of('work'), InboxSubject::of('garden')], $caller->subjects);
    }

    public function test_a_key_of_a_user_counts_for_one_repository_and_no_chat(): void
    {
        $user = $this->actor();
        $address = RepositoryAddress::on('git.example.com:3000', 'Team/Site')->get();
        $store = $this->app->make(FetchKeyKeeper::class);
        $caller = $store->callerWith($store->issueForRepository($user, $address))->get();

        $this->assertSame($user->actorId(), $caller->actorId);
        $this->assertSame([], $caller->subjects);
        $this->assertTrue($caller->onlyRepository->get()->equals($address));
    }

    public function test_a_key_no_run_asked_for_counts_for_no_chat(): void
    {
        $this->actor();

        $store = $this->app->make(FetchKeyKeeper::class);
        $key = $store->issueFor($this->agentActor()->actorId(), new None());

        $this->assertSame([], $store->callerWith($key)->get()->subjects);
        $this->assertTrue($store->callerWith('another key')->isEmpty());
    }
}
