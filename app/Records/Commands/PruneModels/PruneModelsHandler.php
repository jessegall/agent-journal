<?php

declare(strict_types=1);

namespace App\Records\Commands\PruneModels;

use App\Bus\Contracts\CommandHandler;
use App\Models\Support\Contracts\Prunable;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * Prunes each model stored under a link alias that is Prunable, through its own prunable() query.
 */
final readonly class PruneModelsHandler implements CommandHandler
{
    public function handle(PruneModelsCommand $command): void
    {
        $classes = array_unique(Relation::morphMap());
        $models = array_map(self::modelOf(...), $classes);

        foreach (array_filter($models, static fn (object $model): bool => $model instanceof Prunable) as $model) {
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
}
