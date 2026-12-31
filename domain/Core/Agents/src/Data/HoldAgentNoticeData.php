<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * Work that waits for an agent in a place of its own: what it is about and what the agent is sent.
 */
final class HoldAgentNoticeData extends CommandData
{
    /**
     * @param  string  $source
     * @param  string  $text
     * @param  Option<string>  $inboxId
     * @param  Option<int>  $version  the version of the message the text holds
     * @param  Option<string>  $writerId  who wrote what the text holds; none for the journal's own words
     */
    public function __construct(
        public readonly string $source,
        public readonly string $text,
        #[Ulid]
        public readonly Option $inboxId,
        public readonly Option $version,
        #[Ulid]
        public readonly Option $writerId = new None(),
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $source
     * @param  string  $text
     * @param  string|Option<string>|null  $inboxId
     * @param  int|Option<int>|null  $version
     * @param  string|Option<string>|null  $writerId
     * @return static
     */
    public static function new(
        string $source,
        string $text,
        string|Option|null $inboxId = null,
        int|Option|null $version = null,
        string|Option|null $writerId = null,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }
}
