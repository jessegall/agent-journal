<?php

declare(strict_types=1);

namespace Tests\Engine\SystemLog;

use App\Engine\SystemLog\Models\SystemLogEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject('app/Engine/SystemLog/migrations/2027_02_20_100000_keep_each_time_of_a_log_entry.php')]
final class SystemLogTimesMigrationTest extends EngineTestCase
{
    public function test_an_upgrade_makes_one_entry_of_those_that_say_the_same_with_the_times_known(): void
    {
        $path = app_path('Engine/SystemLog/migrations/2027_02_20_100000_keep_each_time_of_a_log_entry.php');
        $migration = require $path;
        $migration->down();

        $this->oldEntry('Run 12 stopped', 'first', 3, '2026-12-20 10:00:00+00', '2026-12-21 10:00:00+00');
        $this->oldEntry('Run 45 stopped', 'second', 4, '2026-12-22 10:00:00+00', '2026-12-23 10:00:00+00');
        $this->oldEntry('Another line', 'third', 1, '2026-12-24 10:00:00+00', '2026-12-24 10:00:00+00');

        $migration->up();

        $entry = SystemLogEntry::query()->newestFirst()->get()->last();

        $this->assertSame(2, SystemLogEntry::query()->count());
        $this->assertSame('Run 45 stopped', $entry->message);
        $this->assertSame(7, $entry->times_logged);
        $this->assertSame('2026-12-20', $entry->created_at->toDateString());
        $this->assertCount(4, $entry->logged_times);
    }

    #[WritesRecords('rows of a version that kept no times and told the same messages apart')]
    private function oldEntry(string $message, string $fingerprint, int $times, string $first, string $last): void
    {
        DB::table('system_log_entries')->insert([
            'id' => strtolower((string) Str::ulid()),
            'severity' => 'warning',
            'message' => $message,
            'fingerprint' => md5($fingerprint),
            'times_logged' => $times,
            'created_at' => $first,
            'last_logged_at' => $last,
        ]);
    }
}
