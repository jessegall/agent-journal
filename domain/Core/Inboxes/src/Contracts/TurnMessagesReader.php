<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Contracts;

use App\Engine\Options\Option;
use Domain\Core\Inboxes\Support;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads which messages the running turn of an agent took.
 */
#[Scoped]
#[Bind(Support\TurnMessagesReader::class)]
interface TurnMessagesReader
{
    /**
     * The ids of the messages the writer took in its turn, for what it writes in the inbox; none when that cannot be told.
     *
     * @param  string  $inboxId
     * @param  string  $writerId
     * @return Option<list<string>>
     */
    public function takenBy(string $inboxId, string $writerId): Option;
}
