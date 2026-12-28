<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Exceptions\InvalidSelection;
use App\Engine\Domains\RootModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * Which of the records that wait to read, as a chain: each step gives a new chain.
 */
final readonly class WaitingRecordFilters
{
    /**
     * How many are read unless the caller says otherwise.
     */
    private const int LIMIT = 50;

    /**
     * @param  Actor  $viewer
     * @param  int  $most
     * @param  Option<list<class-string<RootModel>>>  $models  none for the records of every model
     */
    private function __construct(
        public Actor $viewer,
        public int $most = self::LIMIT,
        private Option $models = new None(),
    ) {}

    /**
     * The records that wait for an answer the viewer may give.
     */
    public static function for(Actor $viewer): self
    {
        return new self($viewer);
    }

    /**
     * Keeps only the records of these models.
     *
     * @param  class-string<RootModel>  ...$models
     * @return self
     */
    public function ofTypes(string ...$models): self
    {
        return clone ($this, ['models' => new Some(array_values($models))]);
    }

    /**
     * Reads at most this many records.
     */
    public function limit(int $most): self
    {
        if ($most < 1) {
            throw InvalidSelection::limitBelowOne();
        }

        return clone ($this, ['most' => $most]);
    }

    /**
     * Whether the records of the model are among those to read.
     *
     * @param  class-string<RootModel>  $model
     * @return bool
     */
    public function includes(string $model): bool
    {
        return $this->models->map(in_array($model, ?, true))->getOrElse(true);
    }
}
