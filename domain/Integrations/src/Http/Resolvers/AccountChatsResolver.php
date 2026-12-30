<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Engine\Actors\CurrentActor;
use App\Engine\Actors\JournalOwners;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderChoiceData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Commands\SetNewChatAccess\SetNewChatAccessCommand;
use Domain\Integrations\Contracts\ChatAddress;
use Domain\Integrations\Data\AccountChatLineData;
use Domain\Integrations\Data\AccountChatsData;
use Domain\Integrations\Data\AccountUpdatesData;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Enums\UpdateUse;
use Domain\Integrations\Http\Dialogs\LimitChatsDialog;
use Domain\Integrations\Http\Requests\IntegrationRequest;
use Domain\Integrations\Http\Support\AccountRequestReader;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Models\ChatRepository;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccountReader;
use Domain\Integrations\Support\ServiceSwitchReader;
use Illuminate\Support\Collection;
use Override;

/**
 * What the account is in new chats, and the chats that use it, for its user; none for an account agents cannot use in a
 * chat, and for anyone else.
 *
 * @implements PageResolver<Option<AccountChatsData>>
 */
final readonly class AccountChatsResolver implements PageResolver, PlacedResolver
{
    /**
     * How many chats stand on the page by their name.
     */
    private const int NAMED_LIMIT = 50;

    public function __construct(
        private IntegrationRequest $request,
        private Journal $journal,
        private CurrentActor $current,
        private InboxesApi $inboxes,
        private ChatAccountReader $chatAccounts,
        private AccountRequestReader $requests,
        private ServiceSwitchReader $switches,
        private JournalOwners $owners,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return RecordReference::of($this->request->account());
    }

    /**
     * The chats, the newest choice first, and those that only follow what it is in new chats counted together.
     *
     * @return Option<AccountChatsData>
     */
    #[Override]
    public function resolve(): Option
    {
        $account = $this->request->account();

        if (! $account->isForAgents() || ! $account->isOwnedBy($this->current->actor())) {
            return new None();
        }

        $sets = ChatAccount::query()
            ->forAccount($account->id)
            ->chosenByUser()
            ->turnedOn()
            ->latest('updated_at')
            ->latest('id')
            ->with('account')
            ->inParts()
            ->collect();

        $on = $this->chatAccounts->countingAmong($sets, $account->owner_actor_id);
        $older = $this->chatAccounts->olderAccesses($account->id);
        $followingIds = $this->chatAccounts->followingIds($account);

        $named = $on->take(self::NAMED_LIMIT);
        $kept = $older->groupBy(static fn (ChatAccountAccess $access): string => $access->value);

        $lines = [
            ...$this->linesOf($named->values()),
            ...$kept->map(self::lineOfKept($account, ?))->values(),
            ...self::lineOfFollowing($account, count($followingIds)),
        ];

        $chats = AccountChatsData::from([
            'newChats' => self::newChatsLabelOf($account->new_chats),
            'choices' => self::choicesOf($account),
            'lines' => $lines,
            'count' => $on->count() + $older->count() + count($followingIds),
            'requests' => $this->requests->requestsOf($account),
            'grants' => $this->requests->grantsOf($account),
            'updates' => $this->updatesOf($account),
            'notice' => $this->switches->refusalFor($account->provider)
                ->map(static fn (): string => __('integrations.service_off')),
        ]);

        return new Some($chats);
    }

    /**
     * The chats its user chose something in, by their name.
     *
     * @param  Collection<int, ChatAccount>  $sets
     * @return list<AccountChatLineData>
     */
    private function linesOf(Collection $sets): array
    {
        $inboxIds = $sets->pluck('inbox_id')->map(strval(...))->values()->all();
        $chats = $this->inboxes->findManyById($inboxIds);
        $chosen = $sets->filter(static fn (ChatAccount $set): bool => $set->access->is(ChatAccountAccess::Chosen));
        $names = self::repositoryNamesIn($chosen);
        $lines = [];

        foreach ($sets as $set) {
            foreach (Option::fromValue($chats->firstWhere('id', $set->inbox_id)) as $chat) {
                $lines[] = $this->lineOf($set, $chat, $names[$chat->id] ?? []);
            }
        }

        return $lines;
    }

    /**
     * The names of the repositories on the list of each chat, by the id of the chat, read for all chats together.
     *
     * @param  Collection<int, ChatAccount>  $sets  those of the account that open the list of their chat
     * @return array<string, list<string>>
     */
    private static function repositoryNamesIn(Collection $sets): array
    {
        $names = [];
        $inboxIds = $sets->pluck('inbox_id')->map(strval(...))->values()->all();

        foreach ($sets->take(1) as $set) {
            $listed = ChatRepository::query()
                ->listedInAny($inboxIds)
                ->onServer($set->account->repositoryHost())
                ->inPartsById();

            foreach ($listed as $line) {
                $ofOwner = __('integrations.chat_panel.of_owner', ['owner' => $line->owner]);

                $names[$line->inbox_id][] = $line->name->getOrElse($ofOwner);
            }
        }

        return $names;
    }

    /**
     * One chat with the repositories it reaches.
     *
     * @param  ChatAccount  $set
     * @param  InboxContract  $chat
     * @param  list<string>  $names  the repositories the account reaches there; none when it reaches no list
     * @return AccountChatLineData
     */
    private function lineOf(ChatAccount $set, InboxContract $chat, array $names): AccountChatLineData
    {
        return new AccountChatLineData(
            key: $chat->id,
            name: $chat->label,
            line: Option::when($names !== [], static fn (): string => implode(', ', $names)),
            access: $set->access->label(),
            href: $this->hrefOf($chat->id),
        );
    }

    /**
     * The address of the chat; none while there are no pages of chats.
     *
     * @param  string  $inboxId
     * @return Option<string>
     */
    private function hrefOf(string $inboxId): Option
    {
        foreach ($this->journal->extensions()->implementing(ChatAddress::class)->make() as $address) {
            return new Some($address->hrefOf($inboxId));
        }

        return new None();
    }

    /**
     * The chats that kept what the account was before its user changed it for new chats, as one line.
     *
     * @param  IntegrationAccount  $account
     * @param  Collection<array-key, ChatAccountAccess>  $accesses
     * @return AccountChatLineData
     */
    private static function lineOfKept(IntegrationAccount $account, Collection $accesses): AccountChatLineData
    {
        $access = $accesses->firstOrFail();

        $dialog = DialogReferenceData::forRecord(LimitChatsDialog::class, $account->id);
        $limit = PageActionData::dialog(__('integrations.limit_chats.action'), $dialog);
        $isWide = $access->is(ChatAccountAccess::All);

        return self::lineOfSeveral(
            'older',
            "kept-{$access->value}",
            $accesses->count(),
            $access,
            Option::when($isWide, $limit),
        );
    }

    /**
     * The chats that follow what the account is in new ones, as one line; none when there are none.
     *
     * @param  IntegrationAccount  $account
     * @param  int  $count
     * @return list<AccountChatLineData>
     */
    private static function lineOfFollowing(IntegrationAccount $account, int $count): array
    {
        if ($count === 0) {
            return [];
        }

        return [self::lineOfSeveral('other', 'following', $count, $account->new_chats)];
    }

    /**
     * A line that stands for several chats.
     *
     * @param  string  $words
     * @param  string  $key
     * @param  int  $count
     * @param  ChatAccountAccess  $access
     * @param  Option<PageActionData>  $limit
     * @return AccountChatLineData
     */
    private static function lineOfSeveral(
        string $words,
        string $key,
        int $count,
        ChatAccountAccess $access,
        Option $limit = new None(),
    ): AccountChatLineData {
        return new AccountChatLineData(
            key: $key,
            name: trans_choice("integrations.account_chats.{$words}", $count),
            line: new None(),
            access: $access->label(),
            href: new None(),
            limit: $limit,
        );
    }

    /**
     * What its user can make of it in new chats.
     *
     * @param  IntegrationAccount  $account
     * @return list<ReaderChoiceData>
     */
    private static function choicesOf(IntegrationAccount $account): array
    {
        return array_map(static function (ChatAccountAccess $access) use ($account): ReaderChoiceData {
            $label = self::newChatsLabelOf($access);
            $values = ['access' => $access];
            $action = PageActionData::ofCommand($label, SetNewChatAccessCommand::class, $account->id, $values);

            return ReaderChoiceData::ofAction($action, $access->is($account->new_chats));
        }, $account->chatAccesses());
    }

    /**
     * Whether updates of the journal use the account, for an owner of the journal; none while they have nothing to
     * choose.
     *
     * @param  IntegrationAccount  $account
     * @return Option<AccountUpdatesData>
     */
    private function updatesOf(IntegrationAccount $account): Option
    {
        if ($account->update_use->is(UpdateUse::NotRequested) || ! $this->owners->includes($this->current->actor())) {
            return new None();
        }

        return new Some(AccountUpdatesData::ofAccount($account));
    }

    /**
     * The access in new chats as a user reads it: a chosen repository is there that of the project.
     */
    private static function newChatsLabelOf(ChatAccountAccess $access): string
    {
        if ($access->is(ChatAccountAccess::Chosen)) {
            return __('integrations.account_chats.project_only');
        }

        return $access->label();
    }
}
