<?php

declare(strict_types=1);

use App\Engine\Updates\Attributes\RunsBesideOldVersion;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Lets the round for late starts find what was starting before it: each running start that waits for nothing, and each
 * message whose turn was refused without the agent saying so, which left its agent starting for ever.
 */
return new #[RunsBesideOldVersion('It fills a new column, and adds starts as the old version reads them.')]
class extends Migration
{
    /**
     * The steps at which a start waits or is through, which get no begin.
     */
    private const array NOT_BEGUN = ['place', 'folder', 'project', 'image', 'prompt'];

    /**
     * @return void
     */
    public function up(): void
    {
        DB::table('agent_starts')->where('status', 'running')->orderBy('id')->each($this->keepBegin(...));

        DB::table('turn_deliveries')->where('status', 'waiting')->orderBy('id')->each($this->startAgain(...));
    }

    /**
     * @return void
     */
    public function down(): void {}

    /**
     * Gives a running start the last moment it moved as its begin.
     */
    private function keepBegin(object $start): void
    {
        $running = collect(json_decode($start->steps, true))->where('status', 'running')->pluck('step');

        if ($running->intersect(self::NOT_BEGUN)->isEmpty()) {
            DB::table('agent_starts')->where('id', $start->id)->update(['began_at' => $start->updated_at]);
        }
    }

    /**
     * Records a start that is due for a waiting delivery after which the agent wrote nothing, and whose start neither
     * runs nor shows as failed.
     */
    private function startAgain(object $delivery): void
    {
        $pair = [
            'actor_id' => $delivery->actor_id,
            'inbox_id' => $delivery->inbox_id,
        ];
        $isShown = DB::table('agent_starts')->where($pair)->whereIn('status', ['running', 'failed'])->exists();

        $isHeard = DB::table('messages')->where($pair)->where('created_at', '>=', $delivery->updated_at)->exists();

        if ($isShown || $isHeard) {
            return;
        }

        $start = [
            'status' => 'running',
            'steps' => '[]',
            'failure' => null,
            'began_at' => $delivery->updated_at,
            'updated_at' => $delivery->updated_at,
        ];

        if (DB::table('agent_starts')->where($pair)->update($start) === 0) {
            $id = strtolower((string) Str::ulid());
            $created = [
                'id' => $id,
                'cause' => 'again',
                'created_at' => $delivery->updated_at,
            ];

            DB::table('agent_starts')->insert([...$pair, ...$start, ...$created]);
        }
    }
};
