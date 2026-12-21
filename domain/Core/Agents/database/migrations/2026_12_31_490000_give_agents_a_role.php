<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What an agent is there for, such as Code reviewer. A subagent was named after its job until now: that becomes its role,
 * and it gets a first and last name of its own.
 */
return new class extends Migration
{
    /**
     * The names a subagent had that say nothing of its job.
     */
    private const array NAMES_WITHOUT_JOB = ['general-purpose', 'default'];

    public function up(): void
    {
        Schema::table('agents', static function (Blueprint $table): void {
            $table->string('role', 120)->nullable();
        });

        $firstNames = $this->namesIn('first-names.txt');
        $lastNames = $this->namesIn('last-names.txt');

        foreach (DB::table('agents')->whereNotNull('subagent_type')->orderBy('id')->get(['id', 'name']) as $agent) {
            DB::table('agents')->where('id', $agent->id)->update([
                'role' => in_array($agent->name, self::NAMES_WITHOUT_JOB, true) ? null : mb_substr($agent->name, 0, 120),
                'name' => $firstNames[array_rand($firstNames)].' '.$lastNames[array_rand($lastNames)],
            ]);
        }
    }

    public function down(): void
    {
        DB::table('agents')->whereNotNull('role')->update(['name' => DB::raw('role')]);

        Schema::table('agents', static function (Blueprint $table): void {
            $table->dropColumn('role');
        });
    }

    /**
     * The names of one list.
     *
     * @param  string  $list
     * @return non-empty-list<string>
     */
    private function namesIn(string $list): array
    {
        return explode("\n", trim((string) file_get_contents(dirname(__DIR__, 2)."/resources/names/{$list}")));
    }
};
