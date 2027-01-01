<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Agents\Contracts\PlaceOnUsersMachine;

/**
 * A machine its user connected, by its name, or any of them that has room.
 */
final class OnMachine extends JournalDto implements PlaceOnUsersMachine
{
    /**
     * The name that stands for whichever machine has the most room.
     */
    public const string ANY = 'any';

    /**
     * @param  string  $name
     * @param  Option<RunOrigin>  $origin  the run whose work it does; none for a chat of a user
     * @param  Option<string>  $project  the project it works in; none for the one of the run
     * @param  Option<string>  $commit  the revision it starts from; none for the newest
     * @param  Option<string>  $sourceInbox  the chat a new chat comes from
     */
    public function __construct(
        public readonly string $name,
        public readonly Option $origin = new None(),
        public readonly Option $project = new None(),
        public readonly Option $commit = new None(),
        public readonly Option $sourceInbox = new None(),
    ) {}

    /**
     * Whether any machine with room will do.
     */
    public function isAny(): bool
    {
        return strtolower($this->name) === self::ANY;
    }
}
