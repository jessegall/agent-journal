<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;

/**
 * An agent works on all the tasks it holds through one task work frame: each stack's frames of one task each become
 * one frame that holds those tasks, oldest first, in the place of the highest; a frame whose work had ended is dropped.
 */
return new class extends Migration
{
    private const string TYPE_KEY = 'tasks.work';

    public function up(): void
    {
        foreach ($this->stacksWithTaskWork() as $stack) {
            $this->save($stack->id, $this->merged($this->framesOf($stack)));
        }
    }

    public function down(): void
    {
        foreach ($this->stacksWithTaskWork() as $stack) {
            $this->save($stack->id, $this->split($this->framesOf($stack)));
        }
    }

    /**
     * @return LazyCollection<int, stdClass>
     */
    private function stacksWithTaskWork(): LazyCollection
    {
        $pattern = '%"'.self::TYPE_KEY.'"%';

        return DB::table('agent_stacks')->select([
            'id',
            'frames',
        ])->whereRaw('frames::text like ?', [$pattern])->lazyById();
    }

    /**
     * @return array{version: int, frames: list<array<string, mixed>>}
     */
    private function framesOf(stdClass $stack): array
    {
        return json_decode($stack->frames, true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @param  array{version: int, frames: list<array<string, mixed>>}  $stored
     */
    private function save(int $stackId, array $stored): void
    {
        $frames = json_encode($stored, JSON_THROW_ON_ERROR);

        DB::table('agent_stacks')->where('id', $stackId)->update([
            'frames' => $frames,
            'version' => DB::raw('version + 1'),
        ]);
    }

    /**
     * @param  array{version: int, frames: list<array<string, mixed>>}  $stored
     * @return array{version: int, frames: list<array<string, mixed>>}
     */
    private function merged(array $stored): array
    {
        $kept = [];
        $tasks = [];
        $highest = null;

        foreach ($stored['frames'] as $frame) {
            if ($frame['typeKey'] !== self::TYPE_KEY || ! array_key_exists('taskId', $frame['values'])) {
                $kept[] = $frame;

                continue;
            }

            if (($frame['values']['isWorking'] ?? true) === true) {
                $values = $frame['values'];
                unset($tasks[$values['taskId']]);
                $tasks[$values['taskId']] = $this->taskOf($values);

                $highest = [
                    'frame' => $frame,
                    'place' => count($kept),
                ];
            }
        }

        if ($highest === null) {
            return [
                'version' => $stored['version'],
                'frames' => $kept,
            ];
        }

        $work = $this->workFrame($highest['frame'], array_values($tasks));
        array_splice($kept, $highest['place'], 0, [$work]);

        return [
            'version' => $stored['version'],
            'frames' => $kept,
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function taskOf(array $values): array
    {
        return [
            'taskId' => $values['taskId'],
            'number' => $values['number'],
            'runNumber' => $values['runNumber'],
            'isHeld' => $values['isHeld'] ?? true,
            'holderId' => $values['holderId'] ?? null,
            'assignmentId' => null,
            'toolUsesSinceLog' => $values['toolUsesSinceLog'] ?? 0,
        ];
    }

    /**
     * @param  array<string, mixed>  $highest
     * @param  list<array<string, mixed>>  $tasks
     * @return array<string, mixed>
     */
    private function workFrame(array $highest, array $tasks): array
    {
        return [
            'id' => $highest['id'],
            'typeKey' => self::TYPE_KEY,
            'schemaVersion' => 1,
            'isBottom' => false,
            'subject' => null,
            'enteredAt' => $highest['enteredAt'],
            'values' => [
                'hasEnded' => false,
                'tasks' => ['items' => $tasks],
            ],
        ];
    }

    /**
     * @param  array{version: int, frames: list<array<string, mixed>>}  $stored
     * @return array{version: int, frames: list<array<string, mixed>>}
     */
    private function split(array $stored): array
    {
        $frames = [];

        foreach ($stored['frames'] as $frame) {
            if ($frame['typeKey'] !== self::TYPE_KEY || ! array_key_exists('tasks', $frame['values'])) {
                $frames[] = $frame;

                continue;
            }

            foreach ($frame['values']['tasks']['items'] as $task) {
                $frames[] = $this->taskFrame($frame, $task);
            }
        }

        return [
            'version' => $stored['version'],
            'frames' => $frames,
        ];
    }

    /**
     * @param  array<string, mixed>  $work
     * @param  array<string, mixed>  $task
     * @return array<string, mixed>
     */
    private function taskFrame(array $work, array $task): array
    {
        return [
            'id' => (string) Str::ulid(),
            'typeKey' => self::TYPE_KEY,
            'schemaVersion' => 1,
            'isBottom' => false,
            'subject' => [
                'id' => $task['taskId'],
                'runNumber' => $task['runNumber'],
            ],
            'enteredAt' => $work['enteredAt'],
            'values' => [
                ...$task,
                'isWorking' => true,
            ],
        ];
    }
};
