<?php

declare(strict_types=1);

namespace Domain\Toolkits\Dto\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use Domain\Toolkits\Data\EntryDefinitionData;
use Domain\Toolkits\Dto\EntryReview;
use Domain\Toolkits\Enums\EntryOrigin;

/**
 * Builds a EntryReview one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class EntryReviewBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'key',
        'origin',
        'name',
        'definition',
        'digest',
        'reachableKeys',
        'commands',
        'expectedVersion',
        'fingerprint',
        'givenFingerprint',
        'isKeyTaken',
    ];

    /**
     * The builder with the key set.
     *
     * @param  string  $key
     * @return self
     */
    public function key(string $key): self
    {
        return $this->with('key', $key);
    }

    /**
     * The builder with the origin set.
     *
     * @param  EntryOrigin  $origin
     * @return self
     */
    public function origin(EntryOrigin $origin): self
    {
        return $this->with('origin', $origin);
    }

    /**
     * The builder with the name set.
     *
     * @param  string  $name
     * @return self
     */
    public function name(string $name): self
    {
        return $this->with('name', $name);
    }

    /**
     * The builder with the definition set.
     *
     * @param  EntryDefinitionData  $definition
     * @return self
     */
    public function definition(EntryDefinitionData $definition): self
    {
        return $this->with('definition', $definition);
    }

    /**
     * The builder with the digest set.
     *
     * @param  string  $digest
     * @return self
     */
    public function digest(string $digest): self
    {
        return $this->with('digest', $digest);
    }

    /**
     * The builder with the reachable keys set.
     *
     * @param  list<string>  $reachableKeys
     * @return self
     */
    public function reachableKeys(array $reachableKeys): self
    {
        return $this->with('reachableKeys', $reachableKeys);
    }

    /**
     * The builder with the commands set.
     *
     * @param  list<string>  $commands
     * @return self
     */
    public function commands(array $commands): self
    {
        return $this->with('commands', $commands);
    }

    /**
     * The builder with the expected version set.
     *
     * @param  int  $expectedVersion
     * @return self
     */
    public function expectedVersion(int $expectedVersion): self
    {
        return $this->with('expectedVersion', $expectedVersion);
    }

    /**
     * The builder with the fingerprint set.
     *
     * @param  string  $fingerprint
     * @return self
     */
    public function fingerprint(string $fingerprint): self
    {
        return $this->with('fingerprint', $fingerprint);
    }

    /**
     * The builder with the given fingerprint set.
     *
     * @param  string  $givenFingerprint
     * @return self
     */
    public function givenFingerprint(string $givenFingerprint): self
    {
        return $this->with('givenFingerprint', $givenFingerprint);
    }

    /**
     * The builder with the is key taken set.
     *
     * @param  bool  $isKeyTaken
     * @return self
     */
    public function isKeyTaken(bool $isKeyTaken): self
    {
        return $this->with('isKeyTaken', $isKeyTaken);
    }

    /**
     * The builder with the author actor id set.
     *
     * @param  Option<string>|string  $authorActorId
     * @return self
     */
    public function authorActorId(mixed $authorActorId): self
    {
        return $this->with('authorActorId', $authorActorId);
    }

    /**
     * The EntryReview of the values set; refused while a required value is missing.
     *
     * @return EntryReview
     *
     * @throws BuildIncomplete
     */
    public function build(): EntryReview
    {
        return $this->built(EntryReview::class, self::REQUIRED);
    }
}
