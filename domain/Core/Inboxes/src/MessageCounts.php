<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Closure;
use Domain\Core\Inboxes\Models\Message;
use Illuminate\Support\Collection;
use Override;

/**
 * Counts the messages of several selections in one query, each up to a limit. A selection without a message is left out.
 *
 * @implements ResultFormat<Collection<string, int>>
 */
final readonly class MessageCounts implements ResultFormat
{
    /**
     * @param  array<string, MessageFilters>  $selections  by the name its count gets
     * @param  int  $most  how many are counted of one selection at most
     */
    public function __construct(private array $selections, private int $most) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): Collection
    {
        if ($this->selections === []) {
            return new Collection();
        }

        $filters->assertLoadsNothing();

        /**
         * @var ModelQuery<Message> $all
         */
        $all = $filters->applyTo($query);

        $messages = array_map(
            fn (MessageFilters $selection, string $name): ModelQuery => $selection->applyTo($all->clone())
                ->reorder()
                ->limit($this->most)
                ->selectRaw('?::text as selection', [$name]),
            $this->selections,
            array_keys($this->selections),
        );

        return $all->toBase()->newQuery()
            ->fromSub(ModelQuery::allOf(...$messages), 'messages')
            ->selectRaw('selection, count(*) as total')
            ->groupBy('selection')
            ->pluck('total', 'selection')
            ->map(static fn (mixed $total): int => (int) $total);
    }
}
