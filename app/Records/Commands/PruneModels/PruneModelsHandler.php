<?php

declare(strict_types=1);

namespace App\Records\Commands\PruneModels;

use App\Bus\Contracts\CommandHandler;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Contracts\Prunable;
use App\Records\LinkRemoval;
use App\Support\Reflection\Contracts\ReflectorFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Prunes each model stored under a link alias that is Prunable, through its own prunable() query; the links of a
 * linked model's records go first, so no link points at a record that is gone.
 */
final readonly class PruneModelsHandler implements CommandHandler
{
    /**
     * The most records whose links one pass forgets.
     */
    private const int LINK_BATCH_LIMIT = 500;

    public function __construct(private LinkRemoval $links, private ReflectorFactory $reflectors) {}

    public function handle(PruneModelsCommand $command): void
    {
        $classes = array_unique(Relation::morphMap());
        $models = array_map(self::modelOf(...), $classes);

        foreach (array_filter($models, self::isPrunable(...)) as $model) {
            $this->forgetLinksOf($model);
            $model->pruneAll();
        }
    }

    /**
     * @param  class-string  $class
     */
    private static function modelOf(string $class): object
    {
        return new $class();
    }

    /**
     * @phpstan-assert-if-true Prunable&Model $model
     */
    private static function isPrunable(object $model): bool
    {
        return $model instanceof Prunable && $model instanceof Model;
    }

    /**
     * Forgets the links of every record the model is about to prune, a batch at a time.
     */
    private function forgetLinksOf(Prunable&Model $model): void
    {
        if (! $this->reflectors->make($model)->uses(Linkable::class)) {
            return;
        }

        $model->prunable()->chunkById(self::LINK_BATCH_LIMIT, $this->forgetLinksOfRecords(...));
    }

    /**
     * @param  Collection<int, Model>  $records
     */
    private function forgetLinksOfRecords(Collection $records): void
    {
        $this->links->forgetModels(array_values($records->all()));
    }
}
