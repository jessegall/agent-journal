<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Bus\Contracts\DisplayDelivery;
use App\Engine\Instructions\InstructionFileSource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Publishing\Contracts\PublishedFileReader;
use App\Engine\Sessions\Dto\PreparedStart;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\SessionReplyPrepared;
use Override;

/**
 * The session starts the current request prepared, kept only while the request runs: the instruction file read as the
 * call came in, and the reply that was sent. Nothing of them is written anywhere else.
 */
final class PreparedStartRegistry implements Contracts\PreparedStartRegistry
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
     * {@inheritDoc}
     */
    #[Override]
    public function admit(RunOrigin $origin, string $hookId): void
    {
        $this->delivery->attempt(SessionReplyPrepared::class, function () use ($origin, $hookId): void {
            $this->files[$hookId] = $this->published->read($origin->actorId, InstructionFileSource::path());
        });
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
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
     * {@inheritDoc}
     */
    #[Override]
    public function get(RunOrigin $origin, string $hookId): Option
    {
        return Option::fromArraysValue($this->starts, $hookId)->filter(
            static fn (PreparedStart $start): bool => $start->origin->equals($origin),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function forget(string $hookId): void
    {
        unset($this->starts[$hookId], $this->files[$hookId]);
    }
}
