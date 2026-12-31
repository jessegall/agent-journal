<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Actions;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Some;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Http\Support\WaitingRequests;
use App\Mcp\JournalServer;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Integrations\Actions\ActionCaller;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Commands\LimitAgent\LimitAgentCommand;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Exceptions\IntegrationChangeRefused;
use Domain\Integrations\Mcp\Tools\CallIntegrationActionTool;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationCall;
use Domain\Integrations\Models\IntegrationChange;
use Domain\Integrations\Support\SignInSeal;
use Domain\Integrations\Tests\Support\OffersActions;
use Domain\Integrations\Tests\Support\SecretsReadWith;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(ActionCaller::class)]
final class ActionCallerTest extends EngineTestCase
{
    use OffersActions;
    use SeedsChanges;

    public function test_an_output_that_arrives_after_the_service_was_disconnected_is_not_given(): void
    {
        [$agent, $account] = $this->reader();

        Http::fake(['api.weather.example/*' => function () use ($account) {
            $this->asActor(
                $account->owner_actor_id,
                fn () => $this->dispatch(new DeleteIntegrationAccountCommand($account->id)),
            );

            return Http::response(['sky' => 'clear']);
        }]);

        $this->readAs($agent, $this->nameOf($account, 'forecast'))
            ->assertHasErrors([ActionRefused::unavailable()->getMessage()])
            ->assertDontSee('clear');
    }

    public function test_a_request_leaves_once_and_outside_every_command_though_what_is_kept_of_it_is_done_again(): void
    {
        [$agent, $account] = $this->reader();

        $level = DB::transactionLevel();
        $levels = [];

        Http::fake(['api.weather.example/*' => function () use (&$levels) {
            $levels[] = DB::transactionLevel();

            return Http::response(['sky' => 'clear']);
        }]);

        $this->readAs($agent, $this->nameOf($account, 'forecast'))->assertHasNoErrors()->assertSee('clear');

        $this->assertSame([$level], $levels);
        $this->assertSame(1, IntegrationCall::query()->count());
    }

    public function test_a_call_is_not_sent_while_as_many_wait_as_may_and_goes_out_once_after_it(): void
    {
        [$agent, $account] = $this->reader();
        $forecast = $this->nameOf($account, 'forecast');
        $waiting = $this->app->make(WaitingRequests::class);

        Http::fake(['api.weather.example/*' => Http::response(['sky' => 'clear'])]);

        $waiting->run(fn () => $waiting->run(
            fn () => $this->readAs($agent, $forecast)->assertHasErrors([ActionRefused::busy()->getMessage()]),
        ));

        Http::assertNothingSent();

        $this->readAs($agent, $forecast)->assertHasNoErrors()->assertSee('clear');

        Http::assertSentCount(1);
    }

    public function test_a_read_is_not_sent_when_it_came_to_need_approval_during_the_call(): void
    {
        $this->fakeSecrets();

        $owner = $this->newActor();
        $account = $this->weatherAccount($owner);
        $accountId = $this->codexAccount('Agents');
        $made = $this->asActor($owner, fn (): AgentResource => $this->agentOn($accountId));
        $agent = $this->app->make(ActorResolver::class)->actorOf($made->actorId);
        $this->workForOwnerOf($account, $agent);
        $forecast = $this->nameOf($account, 'forecast');
        $this->asActor($owner, fn () => $this->dispatch(new LimitAgentCommand(
            $made->id,
            new Some([$account->id => ChatAccountAccess::AtOnce]),
        )));
        $secrets = $this->app->make(SecretStorage::class);

        $this->app->instance(SecretStorage::class, new SecretsReadWith(
            $secrets,
            fn () => $this->listElsewhere($made, new Some([$account->id => ChatAccountAccess::NeedsApproval])),
        ));
        $this->app->forgetInstance(SignInSeal::class);
        Http::fake();

        $this->readAs($agent, $forecast)->assertHasErrors([ActionRefused::unavailable()->getMessage()]);

        Http::assertNothingSent();
    }

    /**
     * Changes the list of the agent as another request does, past everything this one remembers.
     *
     * @param  AgentResource  $agent
     * @param  Some<array<string, ChatAccountAccess>>  $accesses
     */
    #[WritesRecords('a list changed by another request, which this one is not told of')]
    private function listElsewhere(AgentResource $agent, Some $accesses): void
    {
        $values = array_map(static fn (ChatAccountAccess $access): string => $access->value, $accesses->get());

        DB::table('agent_service_limits')
            ->where('actor_id', $agent->actorId)
            ->update(['accesses' => json_encode($values)]);
    }

    public function test_no_answer_is_given_when_the_service_was_closed_while_the_call_was_out(): void
    {
        [$agent, $account] = $this->reader();

        Http::fake(['api.weather.example/*' => function () use ($agent) {
            $this->closeServicesElsewhere($agent->actorId());

            return Http::response(['sky' => 'clear']);
        }]);

        $this->readAs($agent, $this->nameOf($account, 'forecast'))
            ->assertHasErrors()
            ->assertDontSee('clear');
    }

    public function test_a_call_reads_no_more_when_the_owner_connects_more_services(): void
    {
        [$agent, $account] = $this->reader();
        $forecast = $this->nameOf($account, 'forecast');

        Http::fake(['api.weather.example/*' => Http::response(['sky' => 'clear'])]);

        $queriesOfOne = $this->queriesOfCall($agent, $forecast);

        foreach (range(1, 3) as $_) {
            $this->weatherAccount($this->app->make(ActorResolver::class)->actorOf($account->owner_actor_id));
        }

        $this->assertLessThanOrEqual($queriesOfOne, $this->queriesOfCall($agent, $forecast));
    }

    public function test_the_same_change_again_is_the_same_one_and_another_waits_for_it(): void
    {
        $this->startChat();

        $this->prepare();
        $this->prepare()->assertHasNoErrors();

        $change = IntegrationChange::query()->sole();

        $this->prepare('Leuven')->assertHasErrors([
            IntegrationChangeRefused::alreadyWaiting($change->id)->getMessage(),
        ]);

        $this->assertSame(1, IntegrationChange::query()->count());
    }

    /**
     * How many queries one call of the action takes.
     */
    private function queriesOfCall(Actor $agent, string $action): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->readAs($agent, $action)->assertHasNoErrors();

        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    /**
     * An agent that reads the forecast of a service without asking.
     *
     * @return array{Actor, IntegrationAccount}
     */
    private function reader(): array
    {
        $this->fakeSecrets();

        $agent = $this->newActor();
        $account = $this->weatherAccount($this->newActor());

        $this->offer($agent, reads: [$this->nameOf($account, 'forecast')]);
        $this->workForOwnerOf($account, $agent);

        return [$agent, $account];
    }

    /**
     * What the agent is told when it reads the forecast of Gent.
     */
    private function readAs(Actor $agent, string $action): TestResponse
    {
        return $this->asActor($agent, static fn (): TestResponse => JournalServer::tool(
            CallIntegrationActionTool::class,
            [
                'action' => $action,
                'arguments' => ['city' => 'Gent'],
            ],
        ));
    }
}
