<?php

declare(strict_types=1);

namespace Tests\PageSwitches;

use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Contracts\TransferableRecord;
use App\Engine\Records\Exceptions\ShareRefused;
use App\Engine\Records\RecordOwnerFilter;
use App\Engine\Records\RecordReference;
use App\Engine\Reflection\Reflector;
use Domain\Tags\Support\TaggableTypeReader;

/**
 * Asks what may be done with a record, so a test never does to one what it cannot have done to it.
 */
trait AsksWhatRecordsCanDo
{
    /**
     * Whether the record can be commented on.
     */
    private function takesComments(string $record): bool
    {
        return $this->classOfRecord($record)->isDefined()
            && $this->records()->findShownRecord(RecordReference::fromText($record))->isDefined();
    }

    /**
     * Whether the record takes tags.
     */
    private function takesTags(string $record): bool
    {
        $type = RecordReference::fromText($record)->type;

        return $this->app->make(TaggableTypeReader::class)->find($type)->isDefined();
    }

    /**
     * Whether whoever is signed in can share the record.
     */
    private function canBeShared(string $record): bool
    {
        if ($this->classOfRecord($record)->isEmpty()) {
            return false;
        }

        try {
            $this->app->make(RecordOwnerFilter::class)
                ->assertOwned(RecordReference::fromText($record), $this->viewer());
        } catch (ShareRefused) {
            return false;
        }

        return true;
    }

    /**
     * Whether the record goes over to another by the command that hands records over; a task has a command of its own.
     */
    private function canBeHandedOver(string $record): bool
    {
        return ! str_starts_with($record, 'task:') && $this->classOfRecord($record)
            ->map(static fn (string $class): bool => Reflector::isStrictSubtype($class, TransferableRecord::class))
            ->getOrElse(false);
    }

    /**
     * The class of the record; none for one of a type no domain offers.
     */
    private function classOfRecord(string $record): Option
    {
        return $this->records()->findClassOf(RecordReference::fromText($record)->type);
    }

    private function records(): RecordTypeRegistry
    {
        return $this->app->make(RecordTypeRegistry::class);
    }
}
