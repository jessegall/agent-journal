<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;
use Domain\Integrations\Enums\ChatAccountAccess;

/**
 * What the agents of a chat may do with an account.
 */
final class SetChatAccountData extends CommandData
{
    public function __construct(
        public readonly string $inboxId,
        public readonly ChatAccountAccess $access,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(string $inboxId, ChatAccountAccess $access): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
