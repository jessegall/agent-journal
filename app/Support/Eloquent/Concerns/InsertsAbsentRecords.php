<?php

declare(strict_types=1);

namespace App\Support\Eloquent\Concerns;

use App\Support\Eloquent\Contracts\EventSource;
use App\Support\Reads\Contracts\RecordCapture;
use Illuminate\Container\Container;

/**
 * Inserts a model's new row unless its key is taken, for a row that two requests may make at once: the one that wins
 * keeps it and the other reads it. An event source's inserted row opens its slot in the unit, so its constructor
 * raises its fact only then.
 */
trait InsertsAbsentRecords
{
    /**
     * Inserts this new row unless its key is taken, and answers whether it did; a row with no key yet gets its ULID
     * first, as a save gives it. The insert reads nothing, so no read scope applies.
     */
    protected function insertIfAbsent(): bool
    {
        if ($this->usesTimestamps()) {
            $this->updateTimestamps();
        }

        $this->setUniqueIds();

        $inserted = static::query()->withoutGlobalScopes()->insertOrIgnore($this->getAttributes()) === 1;

        if (! $inserted) {
            return false;
        }

        $this->exists = true;
        $this->wasRecentlyCreated = true;
        $this->syncOriginal();

        if ($this->isEventSource()) {
            $capture = Container::getInstance()->make(RecordCapture::class);
            $capture->inserted($this);
            $capture->persisted($this);
        }

        return true;
    }

    private function isEventSource(): bool
    {
        return $this instanceof EventSource;
    }
}
