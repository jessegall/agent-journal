<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Mcp\JournalServer;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\Commands\AssignAgent\AssignAgentCommand;
use Domain\Core\Agents\Data\AssignmentReceiptData;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Agents\Tests\Support\SeedsAssignments;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Integrations\Actions\ActionApprovalGrant;
use Domain\Integrations\Actions\ReadActionsGrant;
use Domain\Integrations\Commands\AllowIntegrationChange\AllowIntegrationChangeCommand;
use Domain\Integrations\Enums\CallOutcome;
use Domain\Integrations\Enums\IntegrationChangeStatus;
use Domain\Integrations\Events\IntegrationChangeDecided;
use Domain\Integrations\Events\IntegrationChangeFinished;
use Domain\Integrations\Exceptions\IntegrationChangeRefused;
use Domain\Integrations\Jobs\SendIntegrationChange;
use Domain\Integrations\Mcp\Tools\CallIntegrationActionTool;
use Domain\Integrations\Models\IntegrationCall;
use Domain\Integrations\Models\IntegrationChange;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Models\Profile;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Throwable;

#[RequiresOptionalDomain(ChatDomain::class)]
#[TestSubject(AllowIntegrationChangeCommand::class)]
final class AllowIntegrationChangeTest extends EngineTestCase
{
    use SeedsAssignments;
    use SeedsChanges;

    public function test_the_owner_has_exactly_what_was_prepared_sent_and_the_agent_is_told(): void
    {
        Http::fake(['api.weather.example/*' => Http::response(['made' => true])]);

        $change = $this->preparedChange();

        $ownerId = $this->owner->actorId();

        $this->recordEvents();
        $this->dispatch(new AllowIntegrationChangeCommand($change->id));

        $this->assertSame(IntegrationChangeStatus::Sent, $change->fresh()->status);

        $this->assertRaised(
            IntegrationChangeDecided::class,
            static fn (IntegrationChangeDecided $decided): bool => $decided->status === IntegrationChangeStatus::Sending
                && $decided->title === $change->title
                && $decided->deciderActorId === $ownerId
                && $decided->reason->isEmpty(),
        );

        $this->assertSame(CallOutcome::Done, IntegrationCall::query()->sole()->outcome);

        Http::assertSentCount(1);

        Http::assertSent(static fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === self::WEATHER_URL.'/alerts'
            && $request->data() === ['city' => 'Gent']);

        $messages = $this->domain(InboxesApi::class)->findMessages(MessageFilters::inInbox($this->chatId)->last(5));

        $this->assertCount(1, $messages);

        $this->assertSame(
            __('integrations.change_message.sent', ['title' => $change->title]),
            $messages->first()->body,
        );
    }

    public function test_an_agent_several_starts_below_the_chat_is_allowed_its_change_and_hears_of_it(): void
    {
        Http::fake(['api.weather.example/*' => Http::response(['made' => true])]);

        [$role, $action, $roleInbox] = $this->lineBelowChat(middlePrepares: 'createAlert');

        $this->prepareAs($role, $roleInbox, $action)->assertHasNoErrors();

        $change = IntegrationChange::query()->sole();

        $this->assertSame($roleInbox, $change->inbox_id->getOrElse('none'));

        $finished = [];

        Event::listen(IntegrationChangeFinished::class, static function (IntegrationChangeFinished $event) use (
            &$finished,
        ): void {
            $finished[] = [$event->status, $event->title, $event->output !== ''];
        });

        $this->dispatch(new AllowIntegrationChangeCommand($change->id));

        $this->assertSame([[IntegrationChangeStatus::Sent, $change->title, true]], $finished);

        $this->assertStringContainsString(
            __('integrations.change_message.sent', ['title' => $change->title]),
            $this->toolRequestOf($role)->context->getOrElse(''),
        );
    }

    public function test_an_agent_gets_no_action_the_profile_of_an_agent_above_it_leaves_out(): void
    {
        [$role, $action, $roleInbox] = $this->lineBelowChat(middlePrepares: 'forecast');

        $this->prepareAs($role, $roleInbox, $action)->assertHasErrors();

        $this->assertSame(0, IntegrationChange::query()->count());
    }

    /**
     * An agent two starts below the one in the chat of the owner, with a profile that prepares an alert, and the name of
     * that action and the inbox it works in. The agent in between is on a profile that prepares the given action alone.
     *
     * @return array{AgentResource, string, string}
     */
    private function lineBelowChat(string $middlePrepares): array
    {
        $this->fakeSecrets();

        $this->owner = $this->actor();
        $this->account = $this->weatherAccount($this->owner);

        $accountId = $this->codexAccount('Line');
        [$top, $lead, $role] = array_map(
            fn (int $number): AgentResource => $this->agentOn($accountId),
            range(1, 3),
        );

        $this->chatId = $this->openInbox('Ticket', [$this->owner, $top])->id;
        $leadInbox = $this->openInbox('Lead', [$top, $lead])->id;
        $roleInbox = $this->openInbox('Role', [$lead, $role])->id;

        $this->assign($top, $lead, $leadInbox, $this->chatId);
        $this->assign($lead, $role, $roleInbox, $leadInbox);

        $action = $this->nameOf($this->account, 'createAlert');

        $this->offer($lead, prepares: [$this->nameOf($this->account, $middlePrepares)]);
        $this->offer($role, prepares: [$action]);

        return [$role, $action, $roleInbox];
    }

    /**
     * Has the parent start the child in an inbox, in a turn about the origin inbox.
     */
    private function assign(AgentResource $parent, AgentResource $child, string $inboxId, string $originId): void
    {
        $receipt = AssignmentReceiptData::new(
            InboxSubject::of($originId),
            hash('sha256', $child->id),
            hash('sha256', $parent->id),
        );

        $command = new AssignAgentCommand($parent->id, $child->id, $inboxId, 'Read the routes.', $receipt);

        $this->asActor($parent, fn () => $this->dispatch($command));
    }

    /**
     * What the agent is told when it prepares an alert in a turn in the inbox.
     */
    private function prepareAs(AgentResource $agent, string $inboxId, string $action): TestResponse
    {
        return $this->asActor($agent, function () use ($agent, $inboxId, $action): TestResponse {
            $this->workInRun($agent, $inboxId);

            return JournalServer::tool(CallIntegrationActionTool::class, [
                'action' => $action,
                'arguments' => ['city' => 'Gent'],
            ]);
        });
    }

    public function test_a_change_picked_up_after_it_shows_unknown_is_never_sent(): void
    {
        Http::fake(['api.weather.example/*' => Http::response(['made' => true])]);
        Queue::fake([SendIntegrationChange::class]);

        $change = $this->preparedChange();

        $this->dispatch(new AllowIntegrationChangeCommand($change->id));

        $this->travel(6)->minutes();

        $this->app->call([new SendIntegrationChange($change->id), 'handle']);

        Http::assertNothingSent();
        $this->assertSame(IntegrationChangeStatus::Unknown, $change->fresh()->currentStatus());
    }

    public function test_a_second_press_sends_nothing_more(): void
    {
        Http::fake(['api.weather.example/*' => Http::response(['made' => true])]);

        $change = $this->preparedChange();

        $this->dispatch(new AllowIntegrationChangeCommand($change->id));

        $this->assertNotAllowed($change->id, IntegrationChangeRefused::class);

        Http::assertSentCount(1);
    }

    public function test_only_the_owner_of_the_integration_allows_it_and_only_in_time(): void
    {
        Http::fake();

        $change = $this->preparedChange();

        $this->asActor($this->agentActor(), fn () => $this->assertNotAllowed($change->id, Throwable::class));

        $this->travel(61)->minutes();

        $this->assertNotAllowed($change->id, IntegrationChangeRefused::class);
        $this->assertSame(IntegrationChangeStatus::Expired, $change->fresh()->currentStatus());

        Http::assertNothingSent();
    }

    public function test_an_action_the_agent_may_no_longer_use_meanwhile_is_not_sent(): void
    {
        Http::fake();

        $change = $this->preparedChange();

        $this->takeActionsAway();

        $this->dispatch(new DeleteInboxCommand($this->chatId));
        $this->dispatch(new AllowIntegrationChangeCommand($change->id));

        $this->assertSame(IntegrationChangeStatus::NotSent, $change->fresh()->status);

        Http::assertNothingSent();
    }

    public function test_a_service_that_never_outputs_leaves_the_outcome_unknown_and_is_not_asked_again(): void
    {
        Http::fake(['api.weather.example/*' => Http::failedConnection()]);

        $change = $this->preparedChange();

        $this->dispatch(new AllowIntegrationChangeCommand($change->id));

        $this->assertSame(IntegrationChangeStatus::Unknown, $change->fresh()->status);

        Http::assertSentCount(1);
    }

    /**
     * Expects allowing the change to be refused.
     *
     * @param  string  $changeId
     * @param  class-string<Throwable>  $expected
     * @return void
     */
    private function assertNotAllowed(string $changeId, string $expected): void
    {
        try {
            $this->dispatch(new AllowIntegrationChangeCommand($changeId));
        } catch (Throwable $refused) {
            $this->assertInstanceOf($expected, $refused);

            return;
        }

        $this->fail('The change was allowed.');
    }

    /**
     * Has the profile of the agent give it no action any more.
     */
    private function takeActionsAway(): void
    {
        $profile = Profile::query()->forAgent($this->agent->actorId())->sole();

        $nothing = [
            ReadActionsGrant::KEY => [],
            ActionApprovalGrant::KEY => [],
        ];

        $data = UpdateProfileData::new(access: ProfileAccessData::from(['grants' => $nothing]));

        $this->dispatch(new UpdateProfileCommand($profile->id, $data));
    }
}
