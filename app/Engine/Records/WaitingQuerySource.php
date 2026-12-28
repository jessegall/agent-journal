<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Records\Contracts\WaitingRecordSource;
use App\Engine\Records\Dto\WaitingRecord;
use App\Engine\Records\Dto\WaitingViewer;
use Override;

/**
 * A source whose waiting records one query finds. It says which records wait, which of them the viewer may answer and
 * what is shown of each; the order and the limit are the same for all.
 *
 * @template TModel of RootModel
 */
abstract readonly class WaitingQuerySource implements WaitingRecordSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function waitingFor(WaitingViewer $viewer, int $most): array
    {
        return $this->answerableBy($viewer, $this->waiting())
            ->oldest($this->sinceColumn())
            ->limit($most)
            ->get()
            ->map($this->entryOf(...))
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function waitingAmong(array $recordIds): array
    {
        return $this->waiting()->whereKey($recordIds)->textsOf('id');
    }

    /**
     * The records that wait.
     *
     * @return ModelQuery<TModel>
     */
    abstract protected function waiting(): ModelQuery;

    /**
     * Those of the waiting records that the viewer may answer.
     *
     * @param  WaitingViewer  $viewer
     * @param  ModelQuery<TModel>  $waiting
     * @return ModelQuery<TModel>
     */
    abstract protected function answerableBy(WaitingViewer $viewer, ModelQuery $waiting): ModelQuery;

    /**
     * What is shown of the record.
     *
     * @param  TModel  $record
     * @return WaitingRecord
     */
    abstract protected function entryOf(RootModel $record): WaitingRecord;

    /**
     * The column that says since when a record waits.
     */
    protected function sinceColumn(): string
    {
        return 'created_at';
    }
}
