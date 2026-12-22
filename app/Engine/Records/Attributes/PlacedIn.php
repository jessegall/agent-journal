<?php

declare(strict_types=1);

namespace App\Engine\Records\Attributes;

use App\Engine\Records\RecordReference;
use Attribute;
use Illuminate\Database\Eloquent\Model;

/**
 * Says that every event of a group happens in one record, such as one conversation, whose id a property of the event
 * holds, so only the pages about that record hear of it.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class PlacedIn
{
    /**
     * @param  class-string<Model>  $model  the model of the record the events happen in
     * @param  string  $property  the property of each event that holds the id of that record
     */
    public function __construct(public string $model, public string $property) {}

    /**
     * The record the event happened in.
     */
    public function placeOf(object $event): RecordReference
    {
        $id = (string) $event->{$this->property};

        return RecordReference::to($this->model, $id);
    }
}
