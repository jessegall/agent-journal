<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions;
use App\Engine\Sessions\Dto\PreparedStart;
use App\Engine\Sessions\Dto\RunOrigin;
use Illuminate\Container\Attributes\Bind;

/**
 * The session starts the current request prepared, kept only while the request runs: the instruction file read as the
 * call came in, and the reply that was sent. Nothing of them is written anywhere else.
 */
#[Bind(Sessions\PreparedStartRegistry::class)]
interface PreparedStartRegistry
{
    /**
     * Keeps the start the run was given, with the exact text of its reply.
     *
     * @param  RunOrigin  $origin
     * @param  string  $hookId
     * @param  bool  $isAfterCompaction
     * @param  Option<string>  $hook  the reply's text; none when the driver was given nothing to read
     * @return void
     */
    public function keep(RunOrigin $origin, string $hookId, bool $isAfterCompaction, Option $hook = new None()): void;

    /**
     * The start the run was given with that hook call; none for another run or a start the request did not prepare.
     *
     * @param  RunOrigin  $origin
     * @param  string  $hookId
     * @return Option<PreparedStart>
     */
    public function get(RunOrigin $origin, string $hookId): Option;

    /**
     * Lets go of the start.
     */
    public function forget(string $hookId): void;
}
