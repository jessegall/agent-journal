<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Contracts\WaitingRecordReader;
use App\Engine\Records\Dto\WaitingRecord;
use App\Engine\Records\WaitingRecordFilters;

/**
 * Reads what waits for a user of one model, for the test of the source of that model.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait ReadsWaitingRecords
{
    /**
     * The records of the model that wait for the viewer.
     *
     * @param  Actor  $viewer
     * @param  class-string<RootModel>  $model
     * @return list<WaitingRecord>
     */
    protected function waitingFor(Actor $viewer, string $model): array
    {
        $filters = WaitingRecordFilters::for($viewer)->ofTypes($model);

        return $this->app->make(WaitingRecordReader::class)->findMany($filters);
    }
}
