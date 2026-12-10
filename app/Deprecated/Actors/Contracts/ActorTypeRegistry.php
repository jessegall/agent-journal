<?php

declare(strict_types=1);

namespace App\Deprecated\Actors\Contracts;

use PhpOption\Option;

/**
 * The kinds of actors their owners registered, read by their stored types; no list of them is kept anywhere else.
 *
 * @deprecated
 */
interface ActorTypeRegistry
{
    /**
     * Every registered type.
     *
     * @return list<string>
     */
    public function types(): array;

    /**
     * The types a request or a command line may name, those of the classes that are recipient actors.
     *
     * @return list<string>
     */
    public function requestTypes(): array;

    /**
     * The class registered for the type; none for a type nobody registered.
     *
     * @return Option<class-string<StoredActor>>
     */
    public function classOf(string $type): Option;
}
