<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Contracts;

use App\Engine\Options\Option;
use App\Engine\Publishing;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the journal's text an agent is given: from the version it has in use, or as it would be composed now when it
 * has none yet.
 */
#[Scoped]
#[Bind(Publishing\PublishedTextReader::class)]
interface PublishedTextReader
{
    /**
     * The journal's text of the agent; none when it is given none.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function textOf(string $actorId): Option;

    /**
     * The journal's text of the version the agent has in use; none without one.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function pinnedTextOf(string $actorId): Option;

    /**
     * The digest of the version the agent has in use, which changes with any of its files; none without one.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function versionOf(string $actorId): Option;
}
