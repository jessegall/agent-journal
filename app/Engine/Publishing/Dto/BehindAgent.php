<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Publishing\Models\AgentPublication;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * An agent that a publish would give other files, or whose last delivery failed.
 */
final class BehindAgent extends JournalDto
{
    /**
     * @param  string  $actorId
     * @param  Option<string>  $failure  why the last delivery failed; none when it did not
     * @param  bool  $isInternal  whether the journal uses the agent for itself
     * @param  Option<PublicationSnapshot>  $snapshot
     */
    private function __construct(
        #[Ulid]
        public readonly string $actorId,
        public readonly Option $failure,
        public readonly bool $isInternal,
        public readonly Option $snapshot,
    ) {}

    /**
     * The agent of the publication.
     */
    public static function of(AgentPublication $publication, bool $isInternal, bool $withSnapshot = false): self
    {
        $snapshot = $withSnapshot ? $publication->snapshotInUse() : new None();

        return new self($publication->actor_id, $publication->delivery_failure, $isInternal, $snapshot);
    }
}
