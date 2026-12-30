<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Support;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\ActorIds;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\PageMemory;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderChoiceData;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\InboxMemberFilters;
use Domain\Integrations\Commands\SetChatAccount\SetChatAccountCommand;
use Domain\Integrations\Commands\TurnOffChatAccount\TurnOffChatAccountCommand;
use Domain\Integrations\Data\ChatIntegrationData;
use Domain\Integrations\Data\IntegrationActionData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Enums\IntegrationReadiness;
use Domain\Integrations\Http\Cards\IntegrationsCard;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccountReader;
use Domain\Integrations\Support\ServiceSwitchReader;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Reads the accounts of a chat as rows: each of the viewer with what they can set, and those of others that are on.
 */
#[Scoped]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatAccountLineReader
{
    public function __construct(
        private InboxesApi $inboxes,
        private ChatAccountReader $chatAccounts,
        private ActorResolver $actors,
        private ActorUserReader $users,
        private ServiceSwitchReader $switches,
        private PageMemory $page,
    ) {}

    /**
     * The accounts to show, those of the viewer first.
     *
     * @param  string  $chatId
     * @param  Actor  $viewer
     * @return list<IntegrationAccount>
     */
    public function accountsIn(string $chatId, Actor $viewer): array
    {
        $memberIds = $this->inboxes->findMembers(InboxMemberFilters::inInbox($chatId), new ActorIds());

        $accounts = IntegrationAccount::query()
            ->forOwners($memberIds)
            ->loadingDescribedService()
            ->orderBy('number')
            ->get()
            ->filter(static fn (IntegrationAccount $account): bool => $account->isForAgents());

        $accesses = $this->accessesOf($accounts, $chatId);

        return $accounts
            ->filter(static fn (IntegrationAccount $account): bool => $account->isOwnedBy($viewer)
                || $accesses[$account->id]->isNot(ChatAccountAccess::Off))
            ->sortBy(static fn (IntegrationAccount $account): int => $account->isOwnedBy($viewer) ? 0 : 1)
            ->values()
            ->all();
    }

    /**
     * What the agents of the chat may do with the account.
     */
    public function accessOf(IntegrationAccount $account, string $chatId): ChatAccountAccess
    {
        return $this->accessesOf(new Collection([$account]), $chatId)[$account->id];
    }

    /**
     * What the agents of the chat may do with each of the accounts, read once for all parts of a page.
     *
     * @param  Collection<int, IntegrationAccount>  $accounts
     * @param  string  $chatId
     * @return array<string, ChatAccountAccess>
     */
    private function accessesOf(Collection $accounts, string $chatId): array
    {
        $byId = $accounts->keyBy('id');
        $accountIds = $accounts->map(static fn (IntegrationAccount $account): string => $account->id);

        return $this->page->rememberEach(
            self::class.$chatId,
            $accountIds->values()->all(),
            fn (array $ids): array => $this->chatAccounts->accessesIn($chatId, $byId->only($ids)->values()),
        );
    }

    /**
     * The account as a row for the viewer.
     */
    public function accountLineOf(IntegrationAccount $account, string $chatId, Actor $viewer): ChatIntegrationData
    {
        $access = $this->accessOf($account, $chatId);
        $isViewers = $account->isOwnedBy($viewer);
        $isWorking = $account->readiness()->isOneOf(IntegrationReadiness::Connected, IntegrationReadiness::Ready);
        $isServiceOff = $this->switches->refusalFor($account->provider)->isDefined();

        $line = match (true) {
            $isServiceOff => __('integrations.service_off'),
            $isWorking => $this->lineOf($account),
            default => $account->readiness()->label(),
        };

        $parts = $this->holderOf($account, $chatId, $viewer);

        if (Option::fromValue($line)->isDefined()) {
            array_unshift($parts, $line);
        }

        return new ChatIntegrationData(
            key: $account->id,
            icon: $account->icon(),
            name: $account->displayName(),
            line: implode(' · ', $parts),
            needsViewer: $isViewers && ! $isWorking,
            isOff: $access->is(ChatAccountAccess::Off),
            access: $access->label(),
            choices: match (true) {
                $isServiceOff, ! $isViewers, ! $isWorking => [],
                default => self::choicesOf($account, $chatId, $access),
            },
            action: match (true) {
                ! $isViewers => $this->turnOffOf($account, $chatId, $viewer),
                $isWorking => new None(),
                default => new Some(self::signInOf($account)),
            },
            image: $account->image(),
        );
    }

    /**
     * What sets a working account apart: its login, or how much it can do.
     */
    private function lineOf(IntegrationAccount $account): string
    {
        return Option::fromValue($account->describedService)
            ->map(self::actionsOf(...))
            ->getOrElse($account->login->getOrElse(''));
    }

    /**
     * How many actions of the service only read, and how many do more.
     */
    private static function actionsOf(DescribedService $service): string
    {
        $actions = $service->definition->actions;
        $reads = count(array_filter($actions, static fn (IntegrationActionData $action): bool => $action->isRead));

        return __('integrations.chat_panel.actions', [
            'reads' => $reads,
            'changes' => count($actions) - $reads,
        ]);
    }

    /**
     * Whose account it is, in a chat with more than one user.
     *
     * @param  IntegrationAccount  $account
     * @param  string  $chatId
     * @param  Actor  $viewer
     * @return list<string>
     */
    private function holderOf(IntegrationAccount $account, string $chatId, Actor $viewer): array
    {
        if (! $account->isOwnedBy($viewer)) {
            $name = $this->actors->actorOf($account->owner_actor_id)->name();

            return [__('integrations.chat_panel.of_user', ['name' => $name])];
        }

        if ($this->isAlone($chatId, $viewer)) {
            return [];
        }

        return [__('integrations.chat_panel.yours')];
    }

    /**
     * Whether no other user takes part in the chat, asked once for all accounts of a page.
     */
    private function isAlone(string $chatId, Actor $viewer): bool
    {
        return $this->page->remember(self::class.$chatId.$viewer->actorId(), function () use ($chatId, $viewer): bool {
            $filters = InboxFilters::all()->only($chatId)->withNobodyBut($this->users->idsBeside($viewer));

            return $this->inboxes->exists($filters);
        });
    }

    /**
     * What the user of the account can set for the chat.
     *
     * @param  IntegrationAccount  $account
     * @param  string  $chatId
     * @param  ChatAccountAccess  $current
     * @return list<ReaderChoiceData>
     */
    private static function choicesOf(IntegrationAccount $account, string $chatId, ChatAccountAccess $current): array
    {
        return array_map(static function (
            ChatAccountAccess $access,
        ) use ($account, $chatId, $current): ReaderChoiceData {
            $values = [
                'inboxId' => $chatId,
                'access' => $access,
            ];

            $action = PageActionData::ofCommand($access->label(), SetChatAccountCommand::class, $account->id, $values);
            $readsCard = $action->reading([IntegrationsCard::valueName('integrations')]);

            return ReaderChoiceData::ofAction($readsCard, $access->is($current));
        }, $account->chatAccesses());
    }

    /**
     * Turning off the account of somebody else, for who may change the chat.
     *
     * @param  IntegrationAccount  $account
     * @param  string  $chatId
     * @param  Actor  $viewer
     * @return Option<PageActionData>
     */
    private function turnOffOf(IntegrationAccount $account, string $chatId, Actor $viewer): Option
    {
        if (! $this->inboxes->exists(InboxFilters::changeableBy($viewer)->only($chatId))) {
            return new None();
        }

        return ChatAccount::query()->forChat($chatId)->forAccount($account->id)->turnedOn()->option()->map(
            static fn (ChatAccount $set): PageActionData => PageActionData::ofCommand(
                __('integrations.chat_panel.turn_off'),
                TurnOffChatAccountCommand::class,
                $set->id,
            )->reading([IntegrationsCard::valueName('integrations')]),
        );
    }

    /**
     * Opening the page where the user signs in to the account.
     */
    private static function signInOf(IntegrationAccount $account): PageActionData
    {
        $href = route('integrations.show', ['integration' => $account->id]);

        return PageActionData::visit(__('integrations.automation.sign_in'), $href);
    }
}
