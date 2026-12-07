<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Cards;

use App\Support\Eloquent\Contracts\Identifiable;

/**
 * Which source a placement docks: its registered type and its id, opaque to everyone but its owner.
 */
final readonly class DockIdentity implements Identifiable
{
    public function __construct(public string $type, public string $id) {}

    public static function of(Identifiable $source): self
    {
        if (self::isDockIdentity($source)) {
            return $source;
        }

        return new self($source->identityType(), $source->identityId());
    }

    public function identityType(): string
    {
        return $this->type;
    }

    public function identityId(): string
    {
        return $this->id;
    }

    /** @phpstan-assert-if-true self $source */
    private static function isDockIdentity(\App\Support\Eloquent\Contracts\Identifiable $source): bool
    {
        return $source instanceof self;
    }
}
