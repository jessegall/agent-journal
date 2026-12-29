<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Commands;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Integrations\Actions\ActionApprovalGrant;
use Domain\Integrations\Actions\ReadActionsGrant;
use Domain\Integrations\Commands\AllowIntegrationChange\AllowIntegrationChangeCommand;
use Domain\Integrations\Enums\CallOutcome;
use Domain\Integrations\Enums\IntegrationChangeStatus;
use Domain\Integrations\Events\IntegrationChangeDecided;
use Domain\Integrations\Exceptions\IntegrationChangeRefused;
use Domain\Integrations\Jobs\SendIntegrationChange;
use Domain\Integrations\Models\IntegrationCall;
use Domain\Integrations\Tests\Support\SeedsChanges;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Models\Profile;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Throwable;

#[RequiresOptionalDomain(ChatDomain::class)]
#[TestSubject(AllowIntegrationChangeCommand::class)]
final class AllowIntegrationChangeTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsChanges;

    public function test_the_owner_has_exactly_what_was_prepared_sent_and_the_agent_is_told(): void
    {
        Http::fake(['api.weather.example/*' => Http::response(['made' => true])]);

        $change = $this->preparedChange();

        $this->recordEvents();
        $this->dispatch(new AllowIntegrationChangeCommand($change->id));

        $this->assertSame(IntegrationChangeStatus::Sent, $change->fresh()->status);
        $this->assertRaised(IntegrationChangeDecided::class);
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
