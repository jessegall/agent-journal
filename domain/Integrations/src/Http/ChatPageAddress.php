<?php

declare(strict_types=1);

namespace Domain\Integrations\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Integrations\Contracts\ChatAddress;
use Override;

/**
 * The address of the page of a chat, with its Integrations card open.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatPageAddress implements ChatAddress
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hrefOf(string $inboxId): string
    {
        return route('chats.integrations', ['inbox' => $inboxId]);
    }
}
