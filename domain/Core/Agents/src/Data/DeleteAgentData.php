<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * How an agent is deleted: forced, it is deleted while a run keeps it busy, and that run ends.
 */
final class DeleteAgentData extends CommandData
{
    /**
     * @param  bool  $isForced
     * @param  Option<string>  $deletedChatId  the chat that caused the deletion, when there was one
     */
    public function __construct(
        public readonly bool $isForced = false,
        public readonly Option $deletedChatId = new None(),
    ) {}

    /**
     * Gives the validated deletion options.
     *
     * @param  bool  $isForced
     * @param  Option<string>  $deletedChatId
     * @return static
     */
    public static function new(bool $isForced = false, Option $deletedChatId = new None()): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
