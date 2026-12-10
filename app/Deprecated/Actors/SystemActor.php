<?php

declare(strict_types=1);

namespace App\Deprecated\Actors;

use App\Deprecated\Actors\Concerns\IdentifiesActor;
use App\Deprecated\Actors\Contracts\StoredActor;

/**
 * The journal itself as an actor, with no row or inbox. It acts through a trusted entry or during an engine pass.
 *
 * @deprecated
 */
final readonly class SystemActor implements StoredActor
{
    use IdentifiesActor;

    /**
     * The journal's one id, shaped as a ULID so it fits every column that stores an actor id.
     */
    public const string ID = '00000000000000000000000000';

    public const string TYPE = 'system';

    public static function storedType(): string
    {
        return self::TYPE;
    }

    public function actorType(): string
    {
        return self::storedType();
    }

    public function actorId(): string
    {
        return self::ID;
    }
}
