<?php

declare(strict_types=1);

namespace App\Engine\States\Contracts;

use App\Engine\States;
use App\Engine\States\ActorState;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Builds a state from its stored values, with its dependencies given by the container, and reads its values back for
 * storing: the one way a state is built.
 */
#[Scoped]
#[Bind(States\StateBuilder::class)]
interface StateBuilder
{
    /**
     * Builds the state of this class from its saved values.
     *
     * @template TState of ActorState
     *
     * @param  class-string<TState>  $class
     * @param  array<string, mixed>  $values
     * @param  string  $actorId
     * @return TState
     */
    public function build(string $class, array $values, string $actorId): ActorState;

    /**
     * Builds the state of this class from its saved values for no actor, only to read what it does.
     *
     * @template TState of ActorState
     *
     * @param  class-string<TState>  $class
     * @param  array<string, mixed>  $values
     * @return TState
     */
    public function buildWithoutActor(string $class, array $values = []): ActorState;
}
