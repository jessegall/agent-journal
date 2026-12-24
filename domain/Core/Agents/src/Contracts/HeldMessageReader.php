<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Options\Option;
use Domain\Core\Agents\Support;
use Illuminate\Container\Attributes\Bind;

/**
 * Reads which message of someone of another journal waits for a user, as too many came in an hour.
 */
#[Bind(Support\HeldMessageReader::class)]
interface HeldMessageReader
{
    /**
     * The id of the newest message in the inbox no agent answers before a user lets it.
     *
     * @param  string  $inboxId
     * @return Option<string>
     */
    public function heldIn(string $inboxId): Option;
}
