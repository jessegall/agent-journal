<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Concerns;

use App\Deprecated\Models\Support\Contracts\LockingModel;
use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Records\Contracts\RecordProvider;
use App\Deprecated\Records\Exceptions\RecordUnavailable;
use App\Deprecated\Records\Pages\Data\RecordCard;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Database\Eloquent\Model;

/**
 * A record provider over one numbered model: the owner gives the query of the records the actor may read, how one
 * looks as a card, and whether the actor may change it; reads, numbers and batches follow from those.
 *
 * @template TRecord of Model&LockingModel
 *
 * @phpstan-require-implements RecordProvider
 *
 * @deprecated
 */
trait ProvidesModelRecords
{
    /**
     * @return JournalBuilder<TRecord>
     */
    abstract protected function readableRecords(): JournalBuilder;

    /**
     * @param  TRecord  $record
     */
    abstract protected function cardOf(Model $record): RecordCard;

    /**
     * @param  TRecord  $record
     */
    abstract protected function canChange(Model $record): bool;

    abstract protected function linkType(): string;

    /**
     * The card of a numbered record of this provider, under its label such as task 12.
     *
     * @param  TRecord  $record
     */
    protected function numberedCard(
        Model $record,
        string $label,
        string $title,
        string|null $route = null,
        string|null $abstract = null,
    ): RecordCard {
        return RecordCard::from([
            'type' => $this->linkType(),
            'id' => $record->getKey(),
            'number' => (string) $record->getAttribute('number'),
            'label' => $label,
            'title' => $title,
            'abstract' => $abstract,
            'route' => $route,
        ]);
    }

    public function identityOf(int $number): RecordIdentity
    {
        $numbered = $this->readableRecords()->where('number', $number);
        $missing = RecordUnavailable::throwing()->numbered($this->referenceWord(), $number);
        $record = $numbered->firstOr($missing);

        return new RecordIdentity($this->linkType(), (string) $record->getKey());
    }

    public function card(RecordIdentity $record): RecordCard
    {
        return $this->cardOf($this->requireReadable($record));
    }

    /**
     * @return TRecord
     */
    public function requireReadable(RecordIdentity $record): Model&LockingModel
    {
        return $this->readableRecords()->whereKey($record->id)->firstOr(
            RecordUnavailable::throwing()->forActor($record),
        );
    }

    /**
     * @return TRecord
     */
    public function requireWritable(RecordIdentity $record): Model&LockingModel
    {
        $readable = $this->requireReadable($record);

        if (! $this->canChange($readable)) {
            throw RecordUnavailable::forActor($record);
        }

        return $readable;
    }

    public function visibleCards(array $records): array
    {
        $found = $this->readableRecords()->whereKey(
            array_map(fn (RecordIdentity $record) => $record->id, $records),
        )->get()->keyBy(fn (Model $model) => (string) $model->getKey());

        $cards = [];

        foreach ($records as $record) {
            $model = $found->get($record->id);

            if ($model !== null) {
                $cards[] = $this->cardOf($model);
            }
        }

        return $cards;
    }
}
