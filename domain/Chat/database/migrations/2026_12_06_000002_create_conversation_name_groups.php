<?php

declare(strict_types=1);

use App\Deprecated\Records\Models\GlobalGroup;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    private const array SERIES = [
        'Agent',
        'Chat',
    ];

    public function up(): void
    {
        $holder = GlobalGroup::query()->named(GlobalGroup::JOURNAL)->firstOrFail();

        foreach (self::SERIES as $name) {
            DB::table('number_groups')->insertOrIgnore([
                'id' => (string) Str::ulid(),
                'holder_type' => $holder->getMorphClass(),
                'holder_id' => $holder->id,
                'record_type' => $name,
                'last_number' => 0,
            ]);
        }

        DB::statement(<<<'SQL'
            update number_groups
            set last_number = greatest(
                last_number,
                (select coalesce(max(substring(name from 7)::bigint), 0)
                   from agents where name ~ '^Agent [1-9][0-9]{0,13}$')
            ) where record_type = 'Agent'
            SQL);

        DB::statement(<<<'SQL'
            update number_groups
            set last_number = greatest(
                last_number,
                (select coalesce(max(substring(label from 6)::bigint), 0)
                   from inboxes where label ~ '^Chat [1-9][0-9]{0,13}$')
            ) where record_type = 'Chat'
            SQL);
    }

    public function down(): void
    {
        DB::table('number_groups')->whereIn('record_type', self::SERIES)->delete();
    }
};
