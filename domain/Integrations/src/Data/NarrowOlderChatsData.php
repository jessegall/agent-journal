<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\CommandData;
use Spatie\LaravelData\Attributes\Validation\Min;

/**
 * The older chats that from now on reach the repository of their project alone.
 */
final class NarrowOlderChatsData extends CommandData
{
    /**
     * @param  list<string>  $inboxIds
     */
    public function __construct(
        #[Min(1)]
        public readonly array $inboxIds,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  list<string>  $inboxIds
     * @return static
     */
    public static function new(array $inboxIds): static
    {
        return self::validateAndCreate(get_defined_vars());
    }
}
