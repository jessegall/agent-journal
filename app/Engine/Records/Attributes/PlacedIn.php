<?php

declare(strict_types=1);

namespace App\Engine\Records\Attributes;

use App\Engine\Domains\DomainModel;
use App\Engine\Options\None;
use App\Engine\Records\RecordReference;
use Attribute;

/**
 * Says that the events of a group happen in a record, such as one conversation, whose id a property of the event holds,
 * so only the pages about that record get it. A group whose events happen in more than one record has one for each.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final readonly class PlacedIn
{
    /**
     * @param  class-string<DomainModel>|None  $model  the model when it has a registered record type
     * @param  string  $property  the property that names the record, a list of them or one when there is one; an event
     *                            without the property happens in none
     * @param  string|None  $type  the reference type when the property holds a bare id without a registered model
     */
    public function __construct(
        public string|None $model = new None(),
        public string $property = 'subject',
        public string|None $type = new None(),
    ) {}

    /**
     * The records the event happened in.
     *
     * @param  object  $event
     * @return list<RecordReference>
     */
    public function placesOf(object $event): array
    {
        if (! property_exists($event, $this->property)) {
            return [];
        }

        $named = $event->{$this->property};
        $places = [];

        foreach (is_iterable($named) ? $named : [$named] as $id) {
            $places = [...$places, ...$this->placeOf((string) $id)];
        }

        return $places;
    }

    /**
     * Whether the group's events can happen in the record: one of the type the group names, or any record for a group
     * whose events name the type themselves.
     */
    public function canHold(RecordReference $record): bool
    {
        return match (true) {
            is_string($this->model) => $record->isOf($this->model),
            is_string($this->type) => $record->type === $this->type,
            default => true,
        };
    }

    /**
     * The record the text names; none for a text that names none.
     *
     * @param  string  $id
     * @return list<RecordReference>
     */
    private function placeOf(string $id): array
    {
        return match (true) {
            is_string($this->model) => [RecordReference::to($this->model, $id)],
            is_string($this->type) => [new RecordReference($this->type, $id)],
            default => [...RecordReference::findInText($id)],
        };
    }
}
