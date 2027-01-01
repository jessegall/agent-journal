<?php

declare(strict_types=1);

namespace App\Engine\Domains;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\Exceptions\InvalidSelection;
use Closure;
use Override;

/**
 * Gives the actors the records that fit the filters belong to, each once, and builds no record.
 *
 * @implements ResultFormat<list<string>>
 */
final readonly class ActorIds implements ResultFormat
{
    public function __construct(private bool $inIdOrder = false) {}

    /**
     * {@inheritDoc}
     *
     * @return list<string>
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): array
    {
        if (! in_array(BelongsToOneActor::class, class_uses_recursive($query->getModel()), true)) {
            throw InvalidSelection::withoutActor();
        }

        if ($this->inIdOrder) {
            $filters->assertBounded();
            $filters->assertLoadsNothing();

            $selected = $filters->applyTo($query)->reorder()->toBase()->select(['id', 'actor_id']);

            $actorIds = $selected->limit === null
                ? $selected->lazyById(QueryLimit::RECORD_LIMIT)->pluck('actor_id')->all()
                : $selected->orderBy('id')->pluck('actor_id')->all();

            return array_values(array_unique($actorIds));
        }

        $actorIds = $filters->textsOf($query, 'actor_id');

        return array_values(array_unique($actorIds));
    }
}
