<?php

declare(strict_types=1);

use App\Deprecated\Records\Models\GlobalGroup;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Every agent is numbered in the journal like any other numbered record: an agent keeps the number its name carried,
 * and the others are numbered after the highest in the order they were made.
 */
return new class extends Migration
{
    private const string RECORD_TYPE = 'core.agents.agent';

    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table): void {
            $table->ulid('number_group_id')->nullable();
            $table->unsignedBigInteger('number')->nullable();
        });

        $holder = GlobalGroup::query()->named(GlobalGroup::JOURNAL)->firstOrFail();
        $groupId = (string) Str::ulid();

        DB::table('number_groups')->insert([
            'id' => $groupId,
            'holder_type' => $holder->getMorphClass(),
            'holder_id' => $holder->id,
            'record_type' => self::RECORD_TYPE,
            'last_number' => 0,
        ]);

        DB::table('agents')->whereNotNull('name_number')
            ->update(['number_group_id' => $groupId, 'number' => DB::raw('name_number')]);

        DB::statement(<<<'SQL'
            update agents set number_group_id = ?, number = numbered.number
            from (
                select id, (select coalesce(max(name_number), 0) from agents)
                    + row_number() over (order by created_at, id) as number
                from agents where name_number is null
            ) as numbered
            where agents.id = numbered.id
            SQL, [$groupId]);

        DB::table('number_groups')->where('id', $groupId)
            ->update(['last_number' => DB::table('agents')->max('number') ?? 0]);

        Schema::table('agents', function (Blueprint $table): void {
            $table->dropUnique(['name_number']);
            $table->dropColumn('name_number');
            $table->ulid('number_group_id')->nullable(false)->change();
            $table->unsignedBigInteger('number')->nullable(false)->change();
            $table->foreign('number_group_id')->references('id')->on('number_groups')->restrictOnDelete();
            $table->unique(['number_group_id', 'number']);
        });
    }
};
