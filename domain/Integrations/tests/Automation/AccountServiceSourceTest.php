<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Automation;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\DialogReferenceData;
use Domain\Automation\Data\AutomationDraftCardData;
use Domain\Automation\Data\AutomationIntegrationData;
use Domain\Automation\Dto\ServiceStanding;
use Domain\Automation\Enums\ChangePermission;
use Domain\Automation\Enums\ServiceState;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Support\DraftGapFinder;
use Domain\Automation\Support\ServiceRegistry;
use Domain\Automation\Support\ServiceUseBag;
use Domain\Automation\Tests\Support\MakesDrafts;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Core\Agents\Resources\AgentResource;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Integrations\Automation\AccountServiceSource;
use Domain\Integrations\Commands\AcceptIntegrationProposal\AcceptIntegrationProposalCommand;
use Domain\Integrations\Commands\CreateDescribedService\CreateDescribedServiceCommand;
use Domain\Integrations\Commands\DeleteIntegrationAccount\DeleteIntegrationAccountCommand;
use Domain\Integrations\Commands\LimitAgent\LimitAgentCommand;
use Domain\Integrations\Commands\TryServiceAgain\TryServiceAgainCommand;
use Domain\Integrations\Data\ActionChoiceData;
use Domain\Integrations\Data\ServiceDraftData;
use Domain\Integrations\Enums\IntegrationReach;
use Domain\Integrations\Http\Dialogs\SentryDialog;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationCall;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Tests\Support\SeedsProposals;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AccountServiceSource::class)]
final class AccountServiceSourceTest extends EngineTestCase
{
    use MakesDrafts;
    use SeedsInbox;
    use SeedsProposals;

    /**
     * What the service offers: one action that reads without being given anything.
     */
    private const array PATHS = ['/cities' => ['get' => [
        'operationId' => 'cities',
        'summary' => 'List the cities',
    ]]];

    public function test_an_automation_uses_a_service_of_the_owner_of_its_chat_and_of_nobody_else(): void
    {
        $this->startProposing();

        $reference = self::reference($this->weatherAccount($this->user));
        $foreign = self::reference($this->weatherAccount($this->newActor()));
        $draft = $this->draftIn($this->chat()->toText(), ['integrations' => [$reference => []]]);

        $this->assertSame([$reference], $draft->definition()->services()->references());

        $this->assertThrows(
            fn () => $this->changed($draft, ['integrations' => [$foreign => []]]),
            ValidationException::class,
        );

        $offered = $this->services()->offeredIn($this->chat());

        $this->assertSame([$reference], array_map(static fn (ServiceStanding $one): string => $one->reference->get(), $offered));
        $this->assertTrue($offered[0]->hasChanges);
        $this->assertSame(ServiceState::Connected, $offered[0]->state);
    }

    public function test_an_agent_with_a_list_finds_no_service_the_list_closes(): void
    {
        $this->startProposing();
        $this->weatherAccount($this->user);

        $accountId = $this->codexAccount('Agents');
        $agent = $this->asActor($this->user, fn (): AgentResource => $this->agentOn($accountId));
        $actor = $this->app->make(ActorResolver::class)->actorOf($agent->actorId);
        $offered = fn (): array => $this->asActor($actor, fn (): array => $this->services()->offeredIn($this->chat()));

        $this->assertCount(1, $offered());

        $this->asActor($this->user, fn () => $this->dispatch(new LimitAgentCommand($agent->id, new Some([]))));

        $this->assertSame([], $offered());
    }

    public function test_only_the_owner_of_a_service_allows_all_of_its_changes(): void
    {
        $this->startProposing();

        $service = self::reference($this->weatherAccount($this->user));
        $other = $this->newActor();
        $draft = $this->draftIn($this->chat()->toText(), ['integrations' => [$service => []]]);
        $allow = ['integrations' => [$service => ['changes' => 'allow']]];

        $this->assertThrows(
            fn () => $this->asActor($other, fn () => $this->changed($draft, $allow)),
            ValidationException::class,
        );

        $services = $this->changed($draft, $allow)->definition()->services();

        $this->assertSame(ChangePermission::Allow, $services->permissionOf($service));
        $this->assertSame($this->user->actorId(), $services->allowances()[0]->allowedBy);

        $changed = $this->changed($draft, ['integrations' => [$service => ['changes' => 'ask']]]);

        $this->assertFalse($changed->definition()->services()->allowsChanges());
    }

    public function test_nobody_can_say_who_allowed_the_changes(): void
    {
        $this->startProposing();

        $service = self::reference($this->weatherAccount($this->user));

        $forged = [
            'changes' => 'ask',
            'allowedBy' => $this->user->actorId(),
        ];

        $this->assertThrows(
            fn () => $this->draftIn($this->chat()->toText(), ['integrations' => [$service => $forged]]),
            ValidationException::class,
        );
    }

    public function test_the_card_of_a_draft_asks_for_the_sign_in_and_can_leave_the_service_out(): void
    {
        $proposal = $this->proposal();
        $reference = RecordReference::to(IntegrationProposal::class, $proposal->id)->toText();

        $draft = $this->draftIn($this->chat()->toText(), [
            ...self::completeFields(),
            'integrations' => [$reference => []],
        ]);

        $record = RecordReference::to(AutomationDraft::class, $draft->id);
        $card = $this->domain(RecordCardRegistry::class)->cardsOf([$record])[$record->toText()];

        $this->assertInstanceOf(AutomationDraftCardData::class, $card);
        $this->assertSame($proposal->name, $card->title);
        $this->assertSame([__('automation.draft.leave_out'), 'Sign in'], array_column($card->actions, 'label'));

        $this->post($card->actions[0]->href->get());

        $this->assertSame([], $this->storedDraft($draft->id)->definition()->services()->references());
    }

    public function test_a_service_an_agent_proposed_is_left_until_its_owner_signs_in(): void
    {
        $proposal = $this->proposal();
        $reference = RecordReference::to(IntegrationProposal::class, $proposal->id)->toText();

        $draft = $this->draftIn($this->chat()->toText(), [
            ...self::completeFields(),
            'integrations' => [$reference => []],
        ]);

        $gaps = $this->app->make(DraftGapFinder::class);
        $signIn = $this->services()->standingsOf($draft->definition()->services(), $this->chat())[$reference]->action;

        $this->assertSame(route('integrations.proposals.show', $proposal->id), $signIn->get()->href->get());

        $this->assertSame(["integrations.{$reference}"], $gaps->in($draft->definition(), $this->chat()));

        $read = ServiceDraftData::ofProposal($proposal);

        $data = $read->withSignIn($read->reading->signIns[0]->key, $this->weatherSignIn())
            ->toService('Weather', ActionChoiceData::from(['isAll' => true]));

        $this->dispatch(new AcceptIntegrationProposalCommand($proposal->id, $data));

        $this->assertSame([], $gaps->in($draft->definition(), $this->chat()));

        $standing = $this->services()->standingsOf($draft->definition()->services(), $this->chat())[$reference];

        $this->assertSame(self::reference(IntegrationAccount::query()->sole()), $standing->reference->get());
    }

    public function test_a_service_named_before_it_is_connected_is_asked_for_and_used_once_it_is(): void
    {
        $this->startProposing();

        $references = $this->services()->referencesFor(['Weather'], $this->chat());

        $draft = $this->draftIn($this->chat()->toText(), [
            ...self::completeFields(),
            'integrations' => array_fill_keys($references, []),
        ]);

        $uses = $draft->definition()->services();
        $missing = $this->services()->standingsOf($uses, $this->chat())[$references[0]];

        $this->assertSame([ServiceState::NotConnected, 'Weather'], [$missing->state, $missing->name]);
        $this->assertSame(route('integrations.index'), $missing->action->get()->href->get());

        $this->actingAs($this->user);

        $this->get("/automations/{$draft->id}/draft")->assertInertia(static fn (AssertableInertia $page) => $page
            ->where('draft.integrations.0.state', ServiceState::NotConnected->value)
            ->where('draft.turnOn.disabledReason', 'Weather is not connected'));

        $account = self::reference($this->weatherAccount($this->user));

        $this->assertSame([$account], $this->services()->referencesFor(['weather'], $this->chat()));
        $this->assertSame([$account], $this->turnedOn($draft)->services()->references());
    }

    public function test_a_missing_service_that_is_built_in_is_connected_on_the_page_itself(): void
    {
        $this->startProposing();

        $missing = $this->standingOfNamed('Sentry');

        $this->assertSame([ServiceState::NotConnected, Icon::Sentry], [$missing->state, $missing->icon]);

        $this->assertSame(
            DialogReferenceData::to(SentryDialog::class)->key,
            $missing->action->get()->dialog->get()->key,
        );
    }

    public function test_a_service_the_owner_gave_another_name_is_found_by_its_address(): void
    {
        $this->startProposing();

        $address = ['servers' => [['url' => 'https://mcp.sentry.dev']]];
        $draft = $this->weatherDraft($this->weatherSpecification($address));
        $data = $draft->toService('Errors of the shop', ActionChoiceData::from(['isAll' => true]));

        $this->asActor($this->user, fn () => $this->dispatch(new CreateDescribedServiceCommand($data)));

        $account = IntegrationAccount::query()->findOrFail($draft->accountId);

        $this->assertSame(self::reference($account), $this->standingOfNamed('Sentry')->reference->get());
        $this->assertSame(ServiceState::NotConnected, $this->standingOfNamed('Sent')->state);
    }

    public function test_a_service_of_one_chat_is_not_ready_in_another(): void
    {
        $account = $this->approvedIntegration(IntegrationReach::OneChat);
        $elsewhere = $this->chatWith($this->user);
        $service = self::reference($account);
        $draft = $this->draftIn($elsewhere->toText(), ['integrations' => [$service => []]]);
        $services = $draft->definition()->services();

        $this->assertSame(
            [$service => 'Weather is not used in this chat'],
            $this->services()->obstaclesOf($services, $elsewhere),
        );

        $standing = $this->services()->standingsOf($services, $elsewhere)[$service];
        $foreign = AutomationIntegrationData::choice($standing, $this->agent->actorId());

        $this->assertTrue($foreign->action->isEmpty());

        $useHere = AutomationIntegrationData::choice($standing, $this->user->actorId())->action->get();

        $this->assertSame(__('integrations.automation.use_here'), $useHere->label);

        $this->actingAs($this->user);
        $this->post($useHere->href->get())->assertSessionHasNoErrors();

        $this->assertSame([], $this->services()->obstaclesOf($services, $elsewhere));
    }

    public function test_a_service_that_is_gone_shows_without_its_name(): void
    {
        $this->startProposing();

        $account = $this->weatherAccount($this->user);
        $draft = $this->draftIn($this->chat()->toText(), ['integrations' => [self::reference($account) => []]]);

        $this->dispatch(new DeleteIntegrationAccountCommand($account->id));

        $services = $draft->definition()->services();
        $standings = $this->services()->standingsOf($services, $this->chat());
        $shown = AutomationIntegrationData::listOf($services, $standings, $this->user->actorId());

        $this->assertSame(ServiceState::Gone, $shown[0]->state);
        $this->assertSame(__('automation.service_gone'), $shown[0]->name);
        $this->assertCount(1, $this->services()->obstaclesOf($services, $this->chat()));
    }

    public function test_a_service_that_gave_no_answer_is_connected_again_once_it_does(): void
    {
        $this->startProposing();

        $account = $this->accountWith(self::PATHS);

        Http::fakeSequence()->push('', 503)->push(['cities' => ['Delft']]);

        $this->tryAgain($account, $this->user);

        $silent = $this->standing();

        $this->assertSame(ServiceState::NoAnswer, $silent->state);

        foreach ($silent->action as $action) {
            $this->actingAs($this->user);

            $this->post($action->href->get())->assertSessionHasNoErrors();
        }

        $this->assertSame(ServiceState::Connected, $this->standing()->state);
        $this->assertTrue($this->standing()->action->isEmpty());
        $this->assertSame(2, IntegrationCall::query()->count());
    }

    /**
     * What the automations of a chat can use.
     */
    private function services(): ServiceRegistry
    {
        return $this->app->make(ServiceRegistry::class);
    }

    /**
     * The chat the agent works in.
     */
    private function chat(): RecordReference
    {
        return RecordReference::to(Inbox::class, $this->chatId);
    }

    /**
     * Another chat of the actor.
     */
    private function chatWith(Actor $actor): RecordReference
    {
        $chat = $this->asActor(
            $actor,
            fn () => $this->openInbox('Other', $actor),
        );

        return RecordReference::to(Inbox::class, $chat->id);
    }

    /**
     * How the service an automation names stands for the chat.
     */
    private function standingOfNamed(string $name): ServiceStanding
    {
        $references = $this->services()->referencesFor([$name], $this->chat());
        $uses = new ServiceUseBag(array_fill_keys($references, []));

        return $this->services()->standingsOf($uses, $this->chat())[$references[0]];
    }

    /**
     * What an automation names the account by.
     */
    private static function reference(IntegrationAccount $account): string
    {
        return RecordReference::to(IntegrationAccount::class, $account->id)->toText();
    }

    /**
     * Tries the service of the account again as the actor.
     */
    private function tryAgain(IntegrationAccount $account, Actor $actor): void
    {
        $this->asActor($actor, fn () => $this->dispatch(new TryServiceAgainCommand($this->serviceOf($account)->id)));
    }

    /**
     * How the only integration of the user stands in their chat.
     */
    private function standing(): ServiceStanding
    {
        $chat = RecordReference::to(Inbox::class, $this->chatId);

        return $this->app->make(ServiceRegistry::class)->offeredIn($chat)[0];
    }

    /**
     * An account of the user whose service offers these paths.
     *
     * @param  array<string, mixed>  $paths
     * @return IntegrationAccount
     */
    private function accountWith(array $paths): IntegrationAccount
    {
        $draft = $this->weatherDraft($this->weatherSpecification(['paths' => $paths]));
        $data = $draft->toService('Weather', ActionChoiceData::from(['isAll' => true]));

        $this->asActor($this->user, fn () => $this->dispatch(new CreateDescribedServiceCommand($data)));

        return IntegrationAccount::query()->findOrFail($draft->accountId);
    }
}
