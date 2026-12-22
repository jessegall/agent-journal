<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The integrations the agents of a chat may use: those of the chat's owner, and whether the viewer may change them.
 */
#[TypeScript]
#[RequiresOptionalDomain(ChatDomain::class)]
final class ChatIntegrationsData extends JournalData
{
    /**
     * @param  string  $ownerName
     * @param  bool  $isOwner  whether the viewer owns the chat, and so may flip the switches
     * @param  list<ChatIntegrationData>  $items
     * @param  string  $manageHref  the Integrations page
     */
    public function __construct(
        public readonly string $ownerName,
        public readonly bool $isOwner,
        #[DataCollectionOf(ChatIntegrationData::class)]
        public readonly array $items,
        public readonly string $manageHref,
    ) {}
}
