<?php

declare(strict_types=1);

namespace Domain\Tasks\Http;

use App\Http\Pages\Contracts\ScopeValue;
use App\Http\Scopes\RouteValue;
use Domain\Tasks\Support\TaskHolderReader;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use Override;

/**
 * The actor the address names with every child agent below it, whose tasks all stand in the actor's own list.
 */
final readonly class ActorWithChildrenValue implements ScopeValue
{
    public function __construct(private RouteValue $actor) {}

    /**
     * The ids of the actor and its child agents.
     *
     * @return list<string>
     */
    #[Override]
    public function of(Request $request, Container $container): array
    {
        $actorId = $this->actor->in($request);

        return $container->make(TaskHolderReader::class)->actorAndChildren($actorId);
    }
}
