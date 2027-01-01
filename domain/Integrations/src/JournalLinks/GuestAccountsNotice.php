<?php

declare(strict_types=1);

namespace Domain\Integrations\JournalLinks;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccountReader;
use Domain\JournalLinks\Contracts\GuestNoticeSource;
use Domain\JournalLinks\JournalLinksDomain;
use Override;

/**
 * Names the accounts of the viewer that are not on by themselves in a chat with guests.
 */
#[RequiresOptionalDomain(JournalLinksDomain::class)]
final readonly class GuestAccountsNotice implements GuestNoticeSource
{
    /**
     * The most accounts of one user that are looked at.
     */
    private const int ACCOUNT_LIMIT = 50;

    public function __construct(private CurrentActor $viewer, private ChatAccountReader $chats) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function noticesFor(string $inboxId): array
    {
        $accounts = IntegrationAccount::query()->forOwners([$this->viewer->actor()->actorId()])
            ->limit(self::ACCOUNT_LIMIT)
            ->get();

        $accountIds = $accounts->map(static fn (IntegrationAccount $account): string => $account->id);

        $chosen = ChatAccount::query()->forChat($inboxId)->forAccounts($accountIds->values()->all())->get()
            ->filter(static fn (ChatAccount $set): bool => $set->is_chosen)
            ->keyBy('account_id');

        $accesses = $this->chats->accessesIn($inboxId, $accounts);

        $names = $accounts
            ->filter(static fn (IntegrationAccount $account): bool => $account->new_chats->isNot(ChatAccountAccess::Off)
                && $accesses[$account->id]->is(ChatAccountAccess::Off)
                && ! $chosen->has($account->id))
            ->map(static fn (IntegrationAccount $account): string => $account->title())
            ->values()
            ->all();

        if ($names === []) {
            return [];
        }

        return [__('integrations.guest.accounts_off', ['names' => implode(', ', $names)])];
    }
}
