<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\QueryLimit;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Tasks\Enums\TaskHolding;
use Domain\Tasks\Enums\TaskStatus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\WritesRecords;

/**
 * Seeds many blocked tasks at once, with the limit on how much one query reads in force.
 */
trait SeedsWaitingTasks
{
    /**
     * Blocked tasks of the holder, each waiting for the subjects that are given for its number.
     *
     * @param  Actor  $holder
     * @param  int  $count
     * @param  array<int, list<array{type: string, subject: string, inbox: string|null}>>  $waitsOfEach
     * @return list<string> the ids of the tasks
     */
    #[WritesRecords('more blocked tasks than a test has time to make')]
    private function blockedTasks(Actor $holder, int $count, array $waitsOfEach): array
    {
        $this->dispatch(new UpdateSettingCommand(QueryLimit::SWITCH, true));

        $actorId = $holder->actorId();
        $tasks = [];
        $waits = [];

        foreach (range(0, $count - 1) as $number) {
            $id = strtolower((string) Str::ulid());
            $tasks[] = [
                'id' => $id,
                'actor_id' => $actorId,
                'number' => 1000 + $number,
                'title' => "Fix socket {$number}",
                'status' => TaskStatus::Blocked->value,
                'blocked_reason' => 'Waiting.',
                'holder_actor_id' => $actorId,
                'holding' => TaskHolding::Held->value,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            foreach ($waitsOfEach[$number] as $wait) {
                $waits[] = [
                    'id' => strtolower((string) Str::ulid()),
                    'task_id' => $id,
                    'type' => $wait['type'],
                    'subject_id' => $wait['subject'],
                    'inbox_id' => $wait['inbox'],
                    'actor_id' => $actorId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        DB::table('tasks')->insert($tasks);
        DB::table('task_waits')->insert($waits);

        return array_column($tasks, 'id');
    }
}
