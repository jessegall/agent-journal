<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Closure;
use Override;

/**
 * Gives a page of distinct message writers in actor id order.
 *
 * @implements ResultFormat<list<string>>
 */
final readonly class MessageWriterIds implements ResultFormat
{
    public const int LIMIT = 100;

    /**
     * @param  Option<string>  $after
     */
    public function __construct(private Option $after = new None()) {}

    /**
     * {@inheritDoc}
     *
     * @return list<string>
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): array
    {
        $filters->assertBounded();
        $filters->assertLoadsNothing();

        $selected = $filters->applyTo($query)->reorder()->distinct()->orderBy('actor_id')->limit(self::LIMIT);

        foreach ($this->after as $after) {
            $selected->where('actor_id', '>', $after);
        }

        return array_map(strval(...), $selected->pluck('actor_id')->values()->all());
    }
}
