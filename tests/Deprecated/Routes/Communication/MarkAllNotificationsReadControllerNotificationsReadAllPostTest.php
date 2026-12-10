<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Communication;

use App\Deprecated\Notifications\Commands\MarkNotificationsRead\MarkNotificationsReadCommand;
use App\Deprecated\Notifications\Dtos\NotificationWatermark;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * A signed-in user marks every notification up to the newest they saw as read.
 */
#[TestsRoute('POST', 'communication.notifications.read-all')]
final class MarkAllNotificationsReadControllerNotificationsReadAllPostTest extends GuardedRouteEntryTestCase
{
    public function test_a_through_past_the_float_range_reaches_the_command_exactly(): void
    {
        $this->recordAsOwner();
        $this->markAllAsOwner('9007199254740993')->assertSessionHasNoErrors();

        $this->journal->assertDispatched(MarkNotificationsReadCommand::class, [
            'selection' => new NotificationWatermark(9007199254740993),
        ]);
    }

    public function test_an_integer_through_stays_the_same_number(): void
    {
        $this->recordAsOwner();
        $this->markAllAsOwner(7)->assertSessionHasNoErrors();

        $this->journal->assertDispatched(MarkNotificationsReadCommand::class, [
            'selection' => new NotificationWatermark(7),
        ]);
    }

    public function test_an_overflowing_or_fractional_through_is_refused_on_its_field(): void
    {
        $this->recordAsOwner();
        $this->markAllAsOwner('9223372036854775808')->assertSessionHasErrors('through');
        $this->markAllAsOwner(7.0)->assertSessionHasErrors('through');
        $this->markAllAsOwner('1e3')->assertSessionHasErrors('through');

        $this->journal->assertNothingDispatched();
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User)
            ->payload([
                'through' => 3,
            ])
            ->reply(MarkNotificationsReadCommand::class, true)
            ->expects(MarkNotificationsReadCommand::class, [
                'selection' => new NotificationWatermark(3),
            ]);
    }

    private function recordAsOwner(): void
    {
        $this->journal->owner()->recordCommands()->recorderReply(MarkNotificationsReadCommand::class, true);
    }

    /**
     * @return TestResponse<Response>
     */
    private function markAllAsOwner(mixed $through): TestResponse
    {
        return $this->actingAs($this->journal->ownerUser())
            ->post(route('communication.notifications.read-all'), ['through' => $through]);
    }
}
