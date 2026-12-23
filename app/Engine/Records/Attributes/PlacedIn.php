<?php

declare(strict_types=1);

namespace App\Engine\Records\Attributes;

use App\Engine\Domains\DomainModel;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Attribute;

/**
 * Says that every event of a group happens in one record, such as one conversation, whose id a property of the event
 * holds, so only the pages about that record get it.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class PlacedIn
{
    /**
     * @param  class-string<DomainModel>|None  $model  the model when it has a registered record type
     * @param  string  $property  the property that names the record
     * @param  string|None  $type  the reference type when the property holds a bare id without a registered model
     */
    public function __construct(
        public string|None $model = new None(),
        public string $property = 'subject',
        public string|None $type = new None(),
    ) {}

    /**
     * The record the event happened in.
     *
     * @param  object  $event
     * @return Option<RecordReference>
     */
    public function placeOf(object $event): Option
    {
        $id = (string) $event->{$this->property};

        return match (true) {
            is_string($this->model) => new Some(RecordReference::to($this->model, $id)),
            is_string($this->type) => new Some(new RecordReference($this->type, $id)),
            default => RecordReference::findInText($id),
        };
    }
}
