<?php

declare(strict_types=1);

namespace App\Http\Agents;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActorSetter;
use App\Agents\AgentContext;
use App\Support\ContainerScope;
use Closure;

/**
 * Runs work as an admitted agent: its context and its actor hold for that work only, and are forgotten after it.
 *
 * @deprecated
 */
final readonly class AgentActorScope
{
    public function __construct(private ContainerScope $scope, private CurrentActorSetter $actors) {}

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    public function within(AdmittedAgent $admitted, Closure $work): mixed
    {
        $context = $admitted->context;

        return $this->scope->with(
            AgentContext::class,
            $context,
            fn () => $this->actors->within(ActorReference::of($context), $admitted->authority, $work),
        );
    }
}
