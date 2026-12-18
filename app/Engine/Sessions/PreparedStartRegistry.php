<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Bus\DisplayDelivery;
use App\Engine\Instructions\InstructionFileSource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Publishing\PublishedFileReader;
use App\Engine\Sessions\Dto\PreparedStart;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\SessionReplyPrepared;

/**
 * The session starts the current request prepared, kept only while the request runs: the instruction file read as the
 * call came in, and the reply that was sent. Nothing of them is written anywhere else.
 */
final class PreparedStartRegistry
{
    /**
     * The instruction file in use of each admitted start, by its hook id; a start whose file could not be read has no
     * entry.
     *
     * @var array<string, Option<string>>
     */
    private array $files = [];

    /**
     * The prepared starts, by their hook id.
     *
     * @var array<string, PreparedStart>
     */
    private array $starts = [];

    public function __construct(
        private readonly PublishedFileReader $published,
        private readonly DisplayDelivery $delivery,
    ) {}

    /**
     * Reads the instruction file the run's agent has in use as its start comes in, before any state answers; a file
     * that cannot be read makes the start's content unavailable, and changes nothing the agent is given.
     */
    public function admit(RunOrigin $origin, string $hookId): void
    {
        $this->delivery->attempt(SessionReplyPrepared::class, function () use ($origin, $hookId): void {
            $this->files[$hookId] = $this->published->read($origin->actorId, InstructionFileSource::path());
        });
    }

    /**
     * Keeps the start the run was given, with the exact text of its reply.
     *
     * @param  RunOrigin  $origin
     * @param  string  $hookId
     * @param  bool  $isAfterCompaction
     * @param  Option<string>  $hook  the reply's text; none when the program was given nothing to read
     * @return void
     */
    public function keep(
        RunOrigin $origin,
        string $hookId,
        bool $isAfterCompaction,
        Option $hook = new None(),
    ): void {
        $isFileRead = array_key_exists($hookId, $this->files);
        $file = $this->files[$hookId] ?? Option::fromValue(null);

        $this->starts[$hookId] = new PreparedStart(
            $origin,
            $hookId,
            $isFileRead,
            $isAfterCompaction,
            $hook,
            $file,
        );
    }

    /**
     * The start the run was given with that hook call; none for another run or a start the request did not prepare.
     *
     * @param  RunOrigin  $origin
     * @param  string  $hookId
     * @return Option<PreparedStart>
     */
    public function get(RunOrigin $origin, string $hookId): Option
    {
        return Option::fromArraysValue($this->starts, $hookId)->filter(
            static fn (PreparedStart $start): bool => $start->origin->isSameAs($origin),
        );
    }

    /**
     * Lets go of the start and its file.
     */
    public function forget(string $hookId): void
    {
        unset($this->starts[$hookId], $this->files[$hookId]);
    }
}
