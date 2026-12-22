<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Domains\EngineServiceProvider;
use Domain\Projects\Jobs\ReadFolderAccess;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(EngineServiceProvider::class)]
final class EngineServiceProviderTest extends EngineTestCase
{
    public function test_the_listed_domains_bring_their_tables(): void
    {
        $this->assertTrue(Schema::hasTable('actors'));
        $this->assertTrue(Schema::hasTable('inboxes'));
        $this->assertTrue(Schema::hasTable('messages'));
    }

    public function test_a_domain_s_pages_send_a_guest_to_sign_in(): void
    {
        $this->withExceptionHandling();

        $this->get('/tasks')->assertRedirect('/login');
    }

    public function test_a_domain_s_scheduled_job_reaches_the_queue(): void
    {
        Queue::fake();

        $event = $this->scheduledEventNamed(ReadFolderAccess::class);

        $event->run($this->app);

        Queue::assertPushed(ReadFolderAccess::class);
    }

    /**
     * The event the scheduler runs under that name.
     */
    private function scheduledEventNamed(string $name): Event
    {
        $events = $this->app->make(Schedule::class)->events();

        return array_find(
            $events,
            static fn (Event $event): bool => $event->description === $name,
        ) ?? throw new LogicException($name);
    }
}
