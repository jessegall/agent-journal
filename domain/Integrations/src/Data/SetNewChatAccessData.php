<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;
use Domain\Integrations\Enums\ChatAccountAccess;

/**
 * What an account is in the chats that start from now on.
 */
final class SetNewChatAccessData extends CommandData
{
    public function __construct(
        public readonly ChatAccountAccess $access,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(ChatAccountAccess $access): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
