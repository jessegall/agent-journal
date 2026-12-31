<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Automation;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\RecordReference;
use Domain\Automation\Commands\CreateAutomation\CreateAutomationCommand;
use Domain\Automation\Commands\UpdateAutomation\UpdateAutomationCommand;
use Domain\Automation\Data\CreateAutomationData;
use Domain\Automation\Data\UpdateAutomationData;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\ReachDecision;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Tests\Support\AutomatesChats;
use Domain\Automation\Tests\Support\UsesAutomationTools;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Integrations\Actions\OfferedActionReader;
use Domain\Integrations\Automation\AutomationAllowanceSource;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Tests\Support\SeedsServices;
use Illuminate\Support\Collection;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(AutomationAllowanceSource::class)]
final class AutomationAllowanceSourceTest extends EngineTestCase
{
    use AutomatesChats;
    use SeedsServices;
    use UsesAutomationTools;

    private Actor $agent;

    private Actor $user;

    private string $chatId;

    private IntegrationAccount $account;

    public function test_changes_are_allowed_only_while_the_turn_is_for_the_automation(): void
    {
        $this->automationThatAllows();

        $this->assertTrue($this->needsApproval());

        $this->runWhatIsDue();
        $this->startTurn();
        $this->readWhatWaits();

        $this->assertFalse($this->needsApproval());

        $this->domain(InboxesApi::class)->send($this->chatId, 'And close the old ones');
        $this->readWhatWaits();

        $this->assertTrue($this->needsApproval());

        $this->travel(1)->minutes();
        $this->startTurn();

        $this->assertTrue($this->needsApproval());
    }

    public function test_an_action_that_changed_since_asks_again(): void
    {
        $this->automationThatAllows();
        $this->runWhatIsDue();
        $this->startTurn();
        $this->readWhatWaits();

        $this->asActor(
            $this->user,
            fn () => $this->replaceService($this->account, $this->draftWithChangedAlert($this->account)),
        );

        $this->assertTrue($this->needsApproval());
    }

    public function test_a_change_of_an_agent_in_what_may_change_everything_needs_an_approval(): void
    {
        $automation = $this->automationThatAllows();

        $changed = $this->asActor($this->agent, fn () => $this->dispatch(new UpdateAutomationCommand(
            $automation->id,
            UpdateAutomationData::validateAndCreate([
                ...self::definition(),
                'version' => $automation->version,
            ]),
        )));

        $stored = Automation::query()->findOrFail($changed->id);

        $this->assertSame([ReachDecision::Pending, AutomationStatus::NeedsYou], [$stored->decision, $stored->status]);
        $this->assertTrue($stored->services()->allowsChanges());
    }

    #[WritesRecords('a sign-in its service refused, which only the service says')]
    public function test_a_run_whose_service_has_no_sign_in_does_not_start_and_says_why(): void
    {
        $automation = $this->automationThatAllows();

        IntegrationAccount::query()->whereKey($this->account->id)->update(['sign_in_refused_at' => now()]);

        $this->runWhatIsDue();

        $run = AutomationRun::query()->sole();

        $this->assertSame(RunStatus::Failed, $run->status);
        $this->assertSame('Weather requires sign-in', $run->reason->get());
        $this->assertSame(AutomationStatus::NeedsYou, $automation->refresh()->status);
        $this->assertTrue($this->waiting()->isEmpty());
    }

    /**
     * An automation of the user that says something in the chat of its agent, and may change everything at the weather
     * service.
     */
    private function automationThatAllows(): Automation
    {
        $this->fakeSecrets();

        [$this->agent, $this->chatId, $this->user] = $this->workingHome();

        $this->account = $this->weatherAccount($this->user);

        $service = RecordReference::to(IntegrationAccount::class, $this->account->id)->toText();

        $data = CreateAutomationData::validateAndCreate([
            ...self::definition(),
            'trigger' => [
                'localTime' => '2027-02-01T08:02',
                'timezone' => 'UTC',
            ],
            'place' => RecordReference::to(Inbox::class, $this->chatId)->toText(),
            'integrations' => [$service => ['changes' => 'allow']],
        ]);

        $created = $this->asActor($this->user, fn () => $this->dispatch(new CreateAutomationCommand($data)));

        return Automation::query()->findOrFail($created->id);
    }

    /**
     * Starts a turn of the agent in the chat.
     */
    private function startTurn(): void
    {
        $this->asActor($this->agent, fn () => $this->workInRun($this->agent, $this->chatId));
    }

    /**
     * Has the agent read every message that waits for it in the chat.
     */
    private function readWhatWaits(): void
    {
        $versions = $this->waiting()->map(static fn (MessageHeader $message): int => $message->version)->all();

        $this->asActor($this->agent, fn () => $this->domain(InboxesApi::class)->read($this->chatId, $versions));
    }

    /**
     * The messages the agent has not read.
     *
     * @return Collection<string, MessageHeader>
     */
    private function waiting(): Collection
    {
        $filters = MessageFilters::inInbox($this->chatId)->unreadBy($this->agent);

        return $this->domain(InboxesApi::class)->findMessages($filters, new MessageHeaders());
    }

    /**
     * Whether an alert the agent wants to make waits for the owner of the service.
     */
    private function needsApproval(): bool
    {
        $action = $this->nameOf($this->account, 'createAlert');

        return $this->app->make(OfferedActionReader::class)->get($this->agent->actorId(), $action)->needsApproval;
    }
}
