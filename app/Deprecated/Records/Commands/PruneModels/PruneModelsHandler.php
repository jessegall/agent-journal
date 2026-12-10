<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Commands\PruneModels;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Contracts\Prunable;
use App\Deprecated\Records\Commands\RemoveLinks\RemoveLinksCommand;
use App\Deprecated\Records\Concerns\RemovesLinks;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use Generator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use App\Deprecated\Records\Commands\PruneModels\PruneModelsCommand;

/**
 * Prunes each model stored under a link alias that is Prunable, through its own prunable() query; the links of a
 * linked model's records go first, so no link points at a record that is gone.
 *
 * @deprecated
 */
#[Atomic]
final readonly class PruneModelsHandler implements CommandHandler
{
    use RemovesLinks;

    /**
     * The most records whose links one pass forgets.
     */
    private const int LINK_BATCH_LIMIT = 500;

    public function __construct(private ReflectorFactory $reflectors) {}

    /**
     * @return Generator<int, RemoveLinksCommand, mixed, void>
     */
    public function handle(PruneModelsCommand $command): Generator
    {
        $classes = array_unique(Relation::morphMap());
        $models = array_map($this->modelOf(...), $classes);

        foreach (array_filter($models, $this->isPrunable(...)) as $model) {
            foreach ($this->linkBatchesOf($model) as $linkIds) {
                yield new RemoveLinksCommand($linkIds);
            }

            $model->pruneAll();
        }
    }

    /**
     * @param  class-string  $class
     */
    private function modelOf(string $class): object
    {
        return new $class();
    }

    /**
     * @phpstan-assert-if-true Prunable&Model $model
     */
    private function isPrunable(object $model): bool
    {
        return $model instanceof Prunable && $model instanceof Model;
    }

    /**
     * The links of every record the model is about to prune, a batch of records at a time; none for a model nothing
     * links to.
     *
     * @return list<list<string>>
     */
    private function linkBatchesOf(Prunable&Model $model): array
    {
        if (! $this->reflectors->make($model)->uses(Linkable::class)) {
            return [];
        }

        $batches = [];
        $chunks = $model->prunable()->lazyById(self::LINK_BATCH_LIMIT)->chunk(self::LINK_BATCH_LIMIT);

        foreach ($chunks as $records) {
            $batches[] = $this->linkIdsOf(array_values($records->all()));
        }

        return $batches;
    }
}
