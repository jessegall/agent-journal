<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Options\Some;
use App\Engine\Sessions\Commands\AddRunSubject\AddRunSubjectCommand;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Support\FetchKeyKeeper;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(FetchKeyKeeper::class)]
final class FetchKeyKeeperTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_key_counts_for_the_chats_of_the_turn_and_for_each_that_reaches_it_later(): void
    {
        $this->actor();

        $agent = $this->agentActor();
        $run = $this->workInRun($agent, 'work');
        $keeper = $this->app->make(FetchKeyKeeper::class);
        $key = $keeper->issueFor($agent->actorId(), self::address(), new Some($run->asResource()));

        $this->dispatch(new AddRunSubjectCommand($run->id, InboxSubject::of('garden')));

        $caller = $keeper->callerWith($key)->get();

        $this->assertSame($agent->actorId(), $caller->actorId);
        $this->assertSame([InboxSubject::of('work'), InboxSubject::of('garden')], $caller->subjects);
    }

    public function test_a_key_of_a_user_counts_for_one_repository_and_no_chat(): void
    {
        $user = $this->actor();
        $keeper = $this->app->make(FetchKeyKeeper::class);
        $caller = $keeper->callerWith($keeper->issueFor($user->actorId(), self::address()))->get();

        $this->assertSame($user->actorId(), $caller->actorId);
        $this->assertSame([], $caller->subjects);
        $this->assertTrue($caller->onlyRepository->get()->equals(self::address()));
    }

    public function test_a_key_no_run_asked_for_counts_for_no_chat(): void
    {
        $this->actor();

        $keeper = $this->app->make(FetchKeyKeeper::class);
        $key = $keeper->issueFor($this->agentActor()->actorId(), self::address());

        $this->assertSame([], $keeper->callerWith($key)->get()->subjects);
        $this->assertTrue($keeper->callerWith('another key')->isEmpty());
    }

    /**
     * The repository a key is for.
     */
    private static function address(): RepositoryAddress
    {
        return RepositoryAddress::on('git.example.com:3000', 'Team/Site')->get();
    }
}
