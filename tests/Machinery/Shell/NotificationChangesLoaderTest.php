<?php

declare(strict_types=1);

namespace Tests\Machinery\Shell;

use App\Http\Loaders\Shell\NotificationChangesLoader;
use App\Notifications\Contracts\Refusals\FieldRefusal;
use App\Notifications\Data\NotificationChangesInput;
use App\Notifications\Exceptions\NotificationCursorInvalid;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The changes of the owner's notifications since a cursor; a cursor not of the owner's own scope is refused as an
 * invalid cursor, which a loader call answers as the cursor field's error.
 */
#[TestsMachinery(NotificationChangesLoader::class)]
final class NotificationChangesLoaderTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_cursor_of_another_scope_is_refused_as_an_invalid_cursor(): void
    {
        $this->journal->owner();

        try {
            $this->app->make(NotificationChangesLoader::class)(
                NotificationChangesInput::validateAndCreate(['since' => 'another-scope-cursor']),
            );
            $this->fail('A foreign cursor was read.');
        } catch (NotificationCursorInvalid $refusal) {
            $this->assertInstanceOf(FieldRefusal::class, $refusal);
            $this->assertSame('cursor', $refusal->field());
        }
    }
}
