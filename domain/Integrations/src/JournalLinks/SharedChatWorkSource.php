<?php

declare(strict_types=1);

namespace Domain\Integrations\JournalLinks;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use Domain\Integrations\Contracts\ChatAddress;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatGithubAccountReader;
use Domain\Integrations\Support\ChatOwnerAccountReader;
use Domain\Integrations\Support\TurnChatReader;
use Domain\JournalLinks\Contracts\LinkedWorkSource;
use Domain\JournalLinks\JournalLinksDomain;
use Override;

/**
 * The integrations the agents of a chat shared with another journal can use there.
 */
#[RequiresOptionalDomain(JournalLinksDomain::class)]
final readonly class SharedChatWorkSource implements LinkedWorkSource
{
    public function __construct(
        private ChatOwnerAccountReader $services,
        private ChatGithubAccountReader $github,
        private TurnChatReader $turns,
        private Journal $journal,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function namesFor(string $inboxId): array
    {
        $chats = $this->turns->chatsIn($inboxId);

        $accounts = array_map(
            static fn (IntegrationAccount $account): string => $account->title(),
            $this->github->accountsFor($chats),
        );

        $services = array_map(
            static fn (DescribedService $service): string => $service->account->service_name,
            $this->services->usedIn($chats),
        );

        return [...$accounts, ...$services];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settingsIn(string $inboxId): Option
    {
        foreach ($this->journal->extensions()->implementing(ChatAddress::class)->make() as $address) {
            $action = PageActionData::visit(__('integrations.chat_panel.label'), $address->hrefOf($inboxId));

            return new Some($action->withIcon(Icon::Connections));
        }

        return new None();
    }
}
