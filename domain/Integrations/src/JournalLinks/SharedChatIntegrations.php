<?php

declare(strict_types=1);

namespace Domain\Integrations\JournalLinks;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Integrations\Models\DescribedService;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatGithubAccountReader;
use Domain\Integrations\Support\ChatOwnerAccounts;
use Domain\Integrations\Support\TurnChatReader;
use Domain\JournalLinks\Contracts\LinkedWorkSource;
use Domain\JournalLinks\JournalLinksDomain;
use Override;

/**
 * The integrations the agents of a chat shared with another journal can use there.
 */
#[RequiresOptionalDomain(JournalLinksDomain::class)]
final readonly class SharedChatIntegrations implements LinkedWorkSource
{
    public function __construct(private ChatOwnerAccounts $services, private ChatGithubAccountReader $github, private TurnChatReader $turns) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function namesFor(string $inboxId): array
    {
        $chats = $this->turns->chatsIn($inboxId);

        return [
            ...array_map(
                static fn (IntegrationAccount $account): string => $account->title(),
                $this->github->accountsFor($chats),
            ),
            ...array_map(
                static fn (DescribedService $service): string => $service->account->service_name,
                $this->services->usedIn($chats),
            ),
        ];
    }
}
