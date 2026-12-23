<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Pruning\RecordPruner;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;

/**
 * Prunes the tables that grow by themselves with a small number of records kept.
 */
trait PrunesRecords
{
    /**
     * Prunes the records with the setting on that number.
     */
    private function pruneKeeping(string $setting, int $kept): void
    {
        $this->dispatch(new UpdateSettingCommand($setting, $kept));

        $this->app->make(RecordPruner::class)();
    }
}
