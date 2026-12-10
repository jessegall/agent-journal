<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\Actor;
use Illuminate\Support\Str;

/**
 * An actor known only by its key: what the engine hands around until users and agents are rebuilt as actors.
 */
final readonly class KeyedActor implements Actor
{
    public function __construct(private string $key) {}

    /**
     * An actor with a new key of its own.
     */
    public static function fresh(): self
    {
        return new self((string) Str::uuid());
    }

    public function getKey(): string
    {
        return $this->key;
    }
}
