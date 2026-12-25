<?php

declare(strict_types=1);

use App\Engine\Records\RecordTypeRenamer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Gives every instruction a number and a status, and turns each rule into an instruction with the same id, number,
 * status, maker and dates, so all that names a rule goes on to name it.
 */
return new class extends Migration
{
    /**
     * The rules go only after each has its instruction and everything that names one is changed.
     */
    public function up(): void
    {
        Schema::table('user_instructions', function (Blueprint $table): void {
            $table->unsignedBigInteger('number')->nullable();
            $table->string('status', 16)->default('active');
            $table->foreignUlid('changed_instruction_id')->nullable()
                ->constrained('user_instructions')
                ->cascadeOnDelete();
        });

        if (Schema::hasTable('rules')) {
            $this->moveRules();
        }

        $used = max($this->lastRuleNumber(), (int) DB::table('user_instructions')->max('number'));
        $highest = $this->numberTheOthersAfter($used);

        Schema::table('user_instructions', function (Blueprint $table): void {
            $table->unsignedBigInteger('number')->nullable(false)->change();
            $table->unique('number');
        });

        $this->startCountingAfter($highest);

        Schema::dropIfExists('rules');
    }

    /**
     * Brings the table of the rules back, empty, and takes the number and the status from the instructions.
     */
    public function down(): void
    {
        Schema::table('user_instructions', static function (Blueprint $table): void {
            $table->dropConstrainedForeignId('changed_instruction_id');
            $table->dropColumn(['number', 'status']);
        });

        DB::statement('drop sequence if exists user_instructions_number_seq');

        Schema::create('rules', static function (Blueprint $table): void {
            $table->ulid('id')->primary();
            $table->string('actor_id', 64);
            $table->unsignedBigInteger('number')->unique();
            $table->string('text', 2000);
            $table->string('status', 16);
            $table->timestampsTz();
        });

        DB::statement('create sequence if not exists rules_number_seq');
    }

    /**
     * Makes an instruction of each rule, below those there are, with its text as the first revision.
     */
    private function moveRules(): void
    {
        $position = (float) DB::table('user_instructions')->max('position');
        $rules = DB::table('rules')->orderBy('number')->get();

        foreach ($rules as $rule) {
            $position++;

            DB::table('user_instructions')->insert([
                'id' => $rule->id,
                'number' => $rule->number,
                'status' => $rule->status,
                'name' => '',
                'body' => $rule->text,
                'text_actor_id' => $rule->actor_id,
                'position' => $position,
                'created_at' => $rule->created_at,
                'updated_at' => $rule->updated_at,
            ]);

            DB::table('user_instruction_revisions')->insert([
                'id' => strtolower((string) Str::ulid()),
                'user_instruction_id' => $rule->id,
                'number' => 1,
                'actor_id' => $rule->actor_id,
                'name' => '',
                'body' => $rule->text,
                'created_at' => $rule->created_at,
            ]);
        }

        if ($rules->isNotEmpty()) {
            new RecordTypeRenamer(DB::connection())->rename('rule', 'instruction');
        }
    }

    /**
     * The highest number a rule ever had, also one that was deleted; 0 when there never was one.
     */
    private function lastRuleNumber(): int
    {
        $isCounted = DB::selectOne("select to_regclass('rules_number_seq') is not null as is_counted")->is_counted;

        if (! $isCounted) {
            return 0;
        }

        $sequence = DB::selectOne('select last_value, is_called from rules_number_seq');

        return $sequence->is_called ? $sequence->last_value : 0;
    }

    /**
     * Gives the instructions there were the numbers after this one, the oldest first; gives back the last number used.
     */
    private function numberTheOthersAfter(int $number): int
    {
        $ids = DB::table('user_instructions')->whereNull('number')
            ->orderBy('created_at')
            ->orderBy('id')
            ->pluck('id');

        foreach ($ids as $id) {
            $number++;

            DB::table('user_instructions')->where('id', $id)->update(['number' => $number]);
        }

        return $number;
    }

    /**
     * Starts the count of new instructions after the highest number there is.
     */
    private function startCountingAfter(int $highest): void
    {
        DB::statement('create sequence if not exists user_instructions_number_seq');
        DB::statement("select setval('user_instructions_number_seq', ?, ?)", [max($highest, 1), $highest > 0]);
    }
};
