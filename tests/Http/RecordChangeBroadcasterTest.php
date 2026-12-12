<?php

declare(strict_types=1);

namespace Tests\Http;

use App\Engine\Testing\Attributes\Tests;
use App\Http\Live\RecordChangeBroadcaster;
use App\Http\Live\RecordsChanged;
use App\Models\User;
use EngineTests\Fixtures\ShelfStocked;
use EngineTests\TestDomainTestCase;
use Illuminate\Support\Facades\Event;

#[Tests(RecordChangeBroadcaster::class)]
final class RecordChangeBroadcasterTest extends TestDomainTestCase
{
    public function test_a_domain_event_is_broadcast_to_every_user_by_its_group(): void
    {
        $user = new User();
        $user->name = 'Ada';
        $user->email = 'ada@example.com';
        $user->password = 'secret-words';
        $user->save();
        Event::fake([RecordsChanged::class]);

        event(new ShelfStocked('shelf-1'));

        Event::assertDispatched(
            RecordsChanged::class,
            static fn (RecordsChanged $change): bool => $change->userId === $user->getKey() && $change->group === 'ShelfEvent',
        );
    }
}
