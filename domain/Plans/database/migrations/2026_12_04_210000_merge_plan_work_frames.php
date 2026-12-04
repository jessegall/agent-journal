<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Str;

/**
 * An agent works on all its plans through one plan work frame: each stack's frames of one plan each become one frame
 * that holds those plans, oldest first, in the place of the highest; a frame whose plan had ended is dropped.
 */
return new class extends Migration
{
    private const string TYPE_KEY = 'plans.work';

    public function up(): void
    {
        foreach ($this->stacksWithPlanWork() as $stack) {
            $this->save($stack->id, $this->merged($this->framesOf($stack)));
        }
    }

    public function down(): void
    {
        foreach ($this->stacksWithPlanWork() as $stack) {
            $this->save($stack->id, $this->split($this->framesOf($stack)));
        }
    }

    /**
     * @return LazyCollection<int, stdClass>
     */
    private function stacksWithPlanWork(): LazyCollection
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
        $plans = [];
        $highest = null;

        foreach ($stored['frames'] as $frame) {
            if ($frame['typeKey'] !== self::TYPE_KEY || ! array_key_exists('planId', $frame['values'])) {
                $kept[] = $frame;

                continue;
            }

            if (($frame['values']['isOpen'] ?? true) === true) {
                $values = $frame['values'];
                unset($plans[$values['planId']]);
                $plans[$values['planId']] = $this->planOf($values);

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

        $work = $this->workFrame($highest['frame'], array_values($plans));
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
    private function planOf(array $values): array
    {
        return [
            'planId' => $values['planId'],
            'number' => $values['number'] ?? 0,
            'hasFinished' => $values['hasFinished'] ?? 0,
            'total' => $values['total'] ?? 0,
            'countedAtMicroseconds' => $values['countedAtMicroseconds'] ?? 0,
        ];
    }

    /**
     * @param  array<string, mixed>  $highest
     * @param  list<array<string, mixed>>  $plans
     * @return array<string, mixed>
     */
    private function workFrame(array $highest, array $plans): array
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
                'plans' => ['items' => $plans],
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
            if ($frame['typeKey'] !== self::TYPE_KEY || ! array_key_exists('plans', $frame['values'])) {
                $frames[] = $frame;

                continue;
            }

            foreach ($frame['values']['plans']['items'] as $plan) {
                $frames[] = $this->planFrame($frame, $plan);
            }
        }

        return [
            'version' => $stored['version'],
            'frames' => $frames,
        ];
    }

    /**
     * @param  array<string, mixed>  $work
     * @param  array<string, mixed>  $plan
     * @return array<string, mixed>
     */
    private function planFrame(array $work, array $plan): array
    {
        return [
            'id' => (string) Str::ulid(),
            'typeKey' => self::TYPE_KEY,
            'schemaVersion' => 1,
            'isBottom' => false,
            'subject' => [
                'id' => $plan['planId'],
                'runNumber' => 1,
            ],
            'enteredAt' => $work['enteredAt'],
            'values' => [
                ...$plan,
                'isOpen' => true,
            ],
        ];
    }
};
