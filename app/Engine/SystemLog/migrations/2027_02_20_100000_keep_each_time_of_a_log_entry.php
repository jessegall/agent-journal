<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * What differs each time the same error is logged.
     */
    private const array VALUE_PATTERNS = [
        '/\b[0-9a-z]{26}\b/i',
        "/'[^']*'/",
        '/=\([^()]*\)/',
        '/\b(?=[a-f-]*\d)[0-9a-f]{8}[0-9a-f-]*\b/i',
        '/\d+/',
    ];

    /**
     * Keeps the times of each log entry, and makes one of the entries that say the same without ids and numbers.
     */
    public function up(): void
    {
        Schema::table('system_log_entries', function (Blueprint $table): void {
            $table->jsonb('logged_times')->default('[]');
        });

        $entries = DB::table('system_log_entries')
            ->orderByDesc('last_logged_at')
            ->get()
            ->map(static fn (object $row): array => (array) $row);

        foreach ($entries->groupBy($this->fingerprintOf(...)) as $fingerprint => $alike) {
            $this->merge($alike, (string) $fingerprint);
        }
    }

    /**
     * Forgets the times; entries that were made one stay one.
     */
    public function down(): void
    {
        Schema::table('system_log_entries', function (Blueprint $table): void {
            $table->dropColumn('logged_times');
        });
    }

    /**
     * What makes two entries the same.
     *
     * @param  array<array-key, mixed>  $entry
     * @return string
     */
    private function fingerprintOf(array $entry): string
    {
        $message = (string) preg_replace(self::VALUE_PATTERNS, '?', $entry['message']);

        if ($entry['exception'] === null) {
            return md5("{$entry['severity']}|{$message}");
        }

        $thrown = json_decode($entry['exception'], true, flags: JSON_THROW_ON_ERROR);

        return md5("{$thrown['class']}|{$thrown['file']}|{$thrown['line']}|{$message}");
    }

    /**
     * Makes the newest of the entries the one of them all, with their count and the times that are known.
     *
     * @param  Collection<int, array<array-key, mixed>>  $entries
     * @param  string  $fingerprint
     */
    private function merge(Collection $entries, string $fingerprint): void
    {
        $newest = $entries->first();

        $times = $entries->pluck('last_logged_at')
            ->merge($entries->pluck('created_at'))
            ->map(static fn (string $time): string => Carbon::parse($time)->toIso8601String())
            ->unique()
            ->sortDesc()
            ->take(100)
            ->values();

        DB::table('system_log_entries')->whereIn('id', $entries->skip(1)->pluck('id')->all())->delete();

        DB::table('system_log_entries')->where('id', $newest['id'])->update([
            'fingerprint' => $fingerprint,
            'times_logged' => $entries->sum('times_logged'),
            'created_at' => $entries->min('created_at'),
            'logged_times' => $times->toJson(),
        ]);
    }
};
