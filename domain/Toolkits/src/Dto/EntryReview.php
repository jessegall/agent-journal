<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Toolkits\Catalogue\ToolkitDigest;
use Domain\Toolkits\Data\EntryDefinitionData;
use Domain\Toolkits\Data\FrozenEntryData;
use Domain\Toolkits\Data\ToolkitManifestData;
use Domain\Toolkits\Dto\Builders\EntryReviewBuilder;
use Domain\Toolkits\Enums\EntryOrigin;

/**
 * A checked change of a catalogue entry, ready to be saved as its next revision: what it saves, what it reaches, the
 * fingerprint of the review as it stands now beside the one its author saw, and whether its key is taken.
 */
#[Buildable]
final class EntryReview extends JournalDto
{
    use EntryReviewBuilder;

    /**
     * @param  string  $key
     * @param  EntryOrigin  $origin
     * @param  string  $name
     * @param  EntryDefinitionData  $definition
     * @param  string  $digest  the SHA-256 of the definition in its canonical order
     * @param  list<string>  $reachableKeys  every entry key the definition reaches, itself included
     * @param  list<string>  $commands  every command name the entry gives, those of the toolkits in it included
     * @param  int  $expectedVersion  the version the change was made from; 0 for a new entry
     * @param  string  $fingerprint  the fingerprint of the review now
     * @param  string  $givenFingerprint  the fingerprint of the review the author saw
     * @param  bool  $isKeyTaken  whether an entry of the key exists, archived ones included
     * @param  Option<string>  $authorActorId  who wrote the change by hand
     */
    public function __construct(
        public readonly string $key,
        public readonly EntryOrigin $origin,
        public readonly string $name,
        public readonly EntryDefinitionData $definition,
        public readonly string $digest,
        public readonly array $reachableKeys,
        public readonly array $commands,
        public readonly int $expectedVersion,
        public readonly string $fingerprint,
        public readonly string $givenFingerprint,
        public readonly bool $isKeyTaken,
        public readonly Option $authorActorId = new None(),
    ) {}

    /**
     * The same review as a change the actor wrote by hand.
     */
    public function writtenBy(Actor $actor): self
    {
        return clone ($this, ['authorActorId' => new Some($actor->actorId())]);
    }

    /**
     * The review of a candidate entry with what it reaches, its fingerprint now and the one its author saw; without that
     * one it stands as its own.
     *
     * @param  FrozenEntryData  $candidate
     * @param  ToolkitManifestData  $closure
     * @param  string  $fingerprint
     * @param  bool  $isKeyTaken
     * @param  Option<string>  $preview
     * @return self
     */
    public static function of(
        FrozenEntryData $candidate,
        ToolkitManifestData $closure,
        string $fingerprint,
        bool $isKeyTaken,
        Option $preview = new None(),
    ): self {
        return self::builder()
            ->key($candidate->reference->key)
            ->origin($candidate->origin)
            ->name($candidate->name)
            ->definition($candidate->definition)
            ->digest(ToolkitDigest::of($candidate->definition->stored()))
            ->reachableKeys($closure->keys())
            ->commands($closure->tree()->commandsUnder($candidate))
            ->expectedVersion($candidate->reference->version - 1)
            ->fingerprint($fingerprint)
            ->givenFingerprint($preview->getOrElse($fingerprint))
            ->isKeyTaken($isKeyTaken)
            ->build();
    }
}
