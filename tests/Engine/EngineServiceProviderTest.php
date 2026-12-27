<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Domains\EngineServiceProvider;
use Domain\Projects\Jobs\ReadFolderAccess;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use LogicException;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(EngineServiceProvider::class)]
final class EngineServiceProviderTest extends EngineTestCase
{
    public function test_the_listed_domains_bring_their_tables(): void
    {
        $this->assertTrue(Schema::hasTable('actors'));
        $this->assertTrue(Schema::hasTable('inboxes'));
        $this->assertTrue(Schema::hasTable('messages'));
    }

    public function test_a_fresh_installation_has_no_reminders(): void
    {
        $this->assertFalse(Schema::hasTable('reminders'));
    }

    public function test_an_upgrade_drops_the_reminders_with_the_links_to_them_and_keeps_every_other_link(): void
    {
        $this->migrate('2026_12_10_660000_create_reminders_table.php');
        $this->writeLink('message', 'reminder');
        $this->writeLink('reminder', 'inbox');

        $keptId = $this->writeLink('message', 'task');

        $this->migrate('2027_01_04_150000_drop_reminders_table.php');

        $this->assertFalse(Schema::hasTable('reminders'));
        $this->assertSame([$keptId], DB::table('record_links')->pluck('id')->all());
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

    #[TestWith(['delete-old-hook-receipts'])]
    #[TestWith(['delete-old-usage-receipts'])]
    #[TestWith(['delete-old-disposable-attempts'])]
    public function test_the_scheduler_can_run_the_clean_up_of_what_the_engine_no_longer_needs(string $name): void
    {
        $event = $this->scheduledEventNamed($name);

        $event->run($this->app);

        $this->assertSame(0, $event->exitCode);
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

    /**
     * Runs one of the journal's migrations.
     */
    private function migrate(string $file): void
    {
        $migration = require database_path("migrations/{$file}");

        $migration->up();
    }

    /**
     * Writes a link between records of the two types, and gives back its id.
     */
    #[WritesRecords('a link to a reminder, a record no domain offers any more')]
    private function writeLink(string $sourceType, string $targetType): string
    {
        $id = Str::lower((string) Str::ulid());

        DB::table('record_links')->insert([
            'id' => $id,
            'actor_id' => $this->newActor()->actorId(),
            'source_type' => $sourceType,
            'source_id' => Str::lower((string) Str::ulid()),
            'target_type' => $targetType,
            'target_id' => Str::lower((string) Str::ulid()),
        ]);

        return $id;
    }
}
