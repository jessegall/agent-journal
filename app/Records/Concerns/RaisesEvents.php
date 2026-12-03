<?php

declare(strict_types=1);

namespace App\Records\Concerns;

use App\Records\Exceptions\RowWriteRefused;
use App\States\Contracts\Events\Event;
use App\Support\Eloquent\Concerns\InsertsAbsentRows;
use App\Support\Eloquent\Contracts\EventSource;
use App\Support\Reads\Contracts\RowCapture;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Model;

/**
 * Keeps the facts a model's own transitions establish, for EventSource; a transition raises only after its save
 * returned true. A recording model writes only what the capture sees: a counter as an attribute and its save, one
 * delete at a time, and an insert that may meet its row through insertIfAbsent.
 *
 * @phpstan-require-implements \App\Support\Eloquent\Contracts\EventSource
 */
trait RaisesEvents
{
    use InsertsAbsentRows;

    /**
     * @var list<Event>
     */
    private array $raised = [];

    /**
     * Captures each save and delete of the model in the event unit of its connection; the capture is resolved at each
     * call, never kept, so every request and job asks its own.
     */
    public static function bootRaisesEvents(): void
    {
        static::created(self::captureInsertedRow(...));
        static::saved(self::capturePersistedRow(...));
        static::deleted(self::capturePersistedRow(...));
    }

    /**
     * @return list<Event>
     */
    public function takeRaisedEvents(): array
    {
        $raised = $this->raised;
        $this->raised = [];

        return $raised;
    }

    /**
     * Keeps a fact about the row for its unit to publish once the row commits; a fact raised with no unit is refused.
     */
    protected function raise(Event $event): void
    {
        Container::getInstance()->make(RowCapture::class)->raising($this);
        $this->raised[] = $event;
    }

    /**
     * Saves the row, and refuses the write when the save did not happen.
     *
     * @throws RowWriteRefused
     */
    protected function saveAndAssert(): void
    {
        if ($this->save()) {
            return;
        }

        throw RowWriteRefused::for(static::class);
    }

    /**
     * Deletes the row, and refuses the write when the delete did not happen.
     *
     * @throws RowWriteRefused
     */
    protected function deleteAndAssert(): void
    {
        if ($this->delete()) {
            return;
        }

        throw RowWriteRefused::for(static::class);
    }

    private static function capturePersistedRow(Model&EventSource $row): void
    {
        Container::getInstance()->make(RowCapture::class)->persisted($row);
    }

    private static function captureInsertedRow(Model&EventSource $row): void
    {
        Container::getInstance()->make(RowCapture::class)->inserted($row);
    }
}
