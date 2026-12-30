<?php

declare(strict_types=1);

namespace App\Engine\Pruning;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\QueryLimit;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Pruning\Attributes\KeepsNewest;
use App\Engine\Pruning\Contracts\Prunable;
use App\Engine\Pruning\Contracts\PrunedByCommand;
use App\Engine\Settings\Contracts\Settings;

/**
 * Deletes the oldest records of every table that grows by itself, once it holds more of them than a user keeps.
 */
#[ReadsWholeTable('the clean-up of old rows reads all it may keep, which is as many as its setting says')]
final readonly class RecordPruner
{
    /**
     * How many records are deleted at once, so no table is held for long.
     */
    private const int BATCH_LIMIT = QueryLimit::RECORD_LIMIT;

    /**
     * How often records are deleted from one table in one run; the next run deletes the rest.
     */
    private const int BATCH_COUNT_LIMIT = 40;

    public function __construct(
        private Journal $journal,
        private Settings $settings,
        private CommandBus $commands,
    ) {}

    /**
     * Deletes the records beyond the newest ones of each prunable model.
     */
    public function __invoke(): void
    {
        $models = $this->journal->extensions()->implementing(Prunable::class);

        foreach ($models->all() as $model) {
            $setting = $model->attribute(KeepsNewest::class)->setting;

            $this->prune($model->make(), $this->settings->numberOf($setting));
        }
    }

    /**
     * Deletes the records of the model beyond the newest ones. Each batch is limited to the prunable records again, so a
     * record that came in use meanwhile is kept.
     */
    private function prune(Prunable $model, int $kept): void
    {
        $beyond = $model->prunable()->offset(max(1, $kept))->limit(self::BATCH_LIMIT);

        for ($batch = 0; $batch < self::BATCH_COUNT_LIMIT; $batch++) {
            $ids = (clone $beyond)->pluck('id')->values()->all();

            if ($ids === []) {
                return;
            }

            $this->pruneBatch($model, $ids);
        }
    }

    /**
     * Deletes those of the records that are still prunable, through the model's command when it has one.
     *
     * @param  Prunable  $model
     * @param  list<string>  $ids
     */
    private function pruneBatch(Prunable $model, array $ids): void
    {
        if ($model instanceof PrunedByCommand) {
            $this->commands->dispatch($model->pruneCommand($ids));

            return;
        }

        $model->prunable()->whereKey($ids)->delete();
    }
}
