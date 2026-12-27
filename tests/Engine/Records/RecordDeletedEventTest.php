<?php

declare(strict_types=1);

namespace Tests\Engine\Records;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Records\Events\RecordDeletedEvent;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\Contracts\RecordCard;
use Domain\Chat\Exceptions\RecordCardConflict;
use Domain\Notes\Events\NoteDeleted;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RecordDeletedEvent::class)]
final class RecordDeletedEventTest extends EngineTestCase
{
    public function test_the_deletion_of_every_record_with_a_card_says_which_record_is_gone(): void
    {
        $cards = $this->app->make(Journal::class)->extensions()->implementing(RecordCard::class);
        $models = array_keys($cards->keyedBy(CardOf::class, 'model', RecordCardConflict::twoCards(...)));
        $events = array_filter(array_map(self::deletionOf(...), $models), class_exists(...));

        $silent = array_filter(
            $events,
            static fn (string $event): bool => ! is_subclass_of($event, RecordDeletedEvent::class),
        );

        $this->assertContains(NoteDeleted::class, $events);
        $this->assertSame([], array_values($silent));
    }

    /**
     * The event a domain names for the deletion of its model.
     *
     * @param  class-string  $model
     * @return string
     */
    private static function deletionOf(string $model): string
    {
        return str_replace('\\Models\\', '\\Events\\', $model).'Deleted';
    }
}
