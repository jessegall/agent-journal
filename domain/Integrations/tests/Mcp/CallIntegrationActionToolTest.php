<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Mcp;

use App\Engine\Actors\Contracts\Actor;
use App\Mcp\JournalServer;
use Domain\Integrations\Commands\CallIntegrationAction\CallIntegrationActionCommand;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Enums\CallOutcome;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Exceptions\ActionRefused;
use Domain\Integrations\Exceptions\IntegrationChangeRefused;
use Domain\Integrations\Mcp\Tools\CallIntegrationActionTool;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationCall;
use Domain\Integrations\Models\IntegrationChange;
use Domain\Integrations\Tests\Support\OffersActions;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(CallIntegrationActionTool::class)]
#[CommandTest(CallIntegrationActionCommand::class)]
final class CallIntegrationActionToolTest extends EngineTestCase
{
    use OffersActions;
    use SeedsChanges;

    public function test_a_read_the_profile_trusts_outputs_at_once_as_outside_text(): void
    {
        Http::fake(['api.weather.example/*' => Http::response(['sky' => 'clear'])]);

        [$agent, $account] = $this->reader();

        $this->readAs($agent, $this->nameOf($account, 'forecast'))
            ->assertHasNoErrors()
            ->assertSee('"external":true')
            ->assertSee('clear')
            ->assertDontSee(self::WEATHER_KEY);

        $this->assertSame(0, IntegrationChange::query()->count());
    }

    public function test_a_read_that_is_also_asked_for_waits_for_the_owner(): void
    {
        Http::fake();
        $this->fakeSecrets();

        $agent = $this->newActor();
        $account = $this->weatherAccount($this->newActor());
        $forecast = $this->nameOf($account, 'forecast');

        $this->offer($agent, reads: [$forecast], prepares: [$forecast]);
        $this->workForOwnerOf($account, $agent);

        $this->readAs($agent, $forecast)->assertSee('"state":"waiting"');

        Http::assertNothingSent();
    }

    public function test_an_agent_without_the_action_and_one_of_a_disconnected_service_send_nothing(): void
    {
        Http::fake();

        [$agent, $account] = $this->reader();

        $forecast = $this->nameOf($account, 'forecast');
        $unavailable = ActionRefused::unavailable()->getMessage();

        $this->readAs($this->newActor(), $forecast)->assertHasErrors([$unavailable]);

        $this->asActor(
            $account->owner_actor_id,
            fn () => $this->dispatch(new DeleteIntegrationAccountCommand($account->id)),
        );

        $this->readAs($agent, $forecast)->assertHasErrors([$unavailable]);

        Http::assertNothingSent();
    }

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

    public function test_anything_that_changes_something_is_prepared_and_not_sent(): void
    {
        Http::fake();

        $this->startChat();

        $this->prepare()->assertHasNoErrors()->assertSee('"state":"waiting"');

        $change = IntegrationChange::query()->sole();

        $this->assertSame($this->agent->actorId(), $change->actor_id);
        $this->assertSame(['city' => 'Gent'], $change->request->body);

        Http::assertNothingSent();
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

    public function test_each_call_is_kept_with_what_came_of_it_and_nothing_of_its_contents(): void
    {
        [$agent, $account] = $this->reader();
        $forecast = $this->nameOf($account, 'forecast');

        Http::fakeSequence()
            ->push(['sky' => 'clear'])
            ->push(['error' => 'No such city'], 404)
            ->push('', 503);

        $this->readAs($agent, $forecast)->assertHasNoErrors();
        $this->readAs($agent, $forecast)->assertHasNoErrors();
        $this->readAs($agent, $forecast)->assertHasErrors([ActionRefused::unreachable()->getMessage()]);

        $calls = IntegrationCall::query()->orderBy('id')->get();

        $this->assertSame(
            [CallOutcome::Done, CallOutcome::Refused, CallOutcome::NoAnswer],
            $calls->pluck('outcome')->all(),
        );

        $this->assertSame(['Read the forecast'], $calls->pluck('action')->unique()->all());
        $this->assertSame([$agent->actorId()], $calls->pluck('actor_id')->unique()->all());
        $this->assertStringNotContainsString('Gent', $calls->toJson());
    }

    public function test_a_refused_key_asks_for_a_new_one_until_a_call_goes_well(): void
    {
        [$agent, $account] = $this->reader();
        $forecast = $this->nameOf($account, 'forecast');

        Http::fakeSequence()->push('', 401)->push('', 429)->push(['sky' => 'clear']);

        $this->readAs($agent, $forecast)->assertHasErrors([ActionRefused::signedOut()->getMessage()]);
        $this->readAs($agent, $forecast)->assertHasErrors([ActionRefused::throttled()->getMessage()]);

        $this->assertSame(IntegrationReadiness::SignInRefused, $account->fresh()->readiness());

        $this->readAs($agent, $forecast)->assertHasNoErrors();

        $this->assertSame(IntegrationReadiness::Connected, $account->fresh()->readiness());
    }

    public function test_an_argument_that_does_not_fit_is_no_call(): void
    {
        [$agent, $account] = $this->reader();

        $this->asActor($agent, fn (): TestResponse => JournalServer::tool(CallIntegrationActionTool::class, [
            'action' => $this->nameOf($account, 'forecast'),
            'arguments' => ['town' => 'Gent'],
        ]))->assertHasErrors();

        $this->assertSame(0, IntegrationCall::query()->count());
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
