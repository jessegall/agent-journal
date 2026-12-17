<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Moves what the memory root held into the states beside it: the tool count into memory.work, the passed mark into
     * memory.marks, and a weighing that is due, with the memories weighed so far, into memory.weigh.
     */
    public function up(): void
    {
        $tops = $this->frames()->groupBy('actor_id')->selectRaw('actor_id, max(depth) as top')->pluck('top', 'actor_id')->all();
        $converted = $this->frames()->where('type', 'memory.work')->pluck('actor_id')->flip()->all();
        $children = [];

        foreach ($this->frames()->where('type', 'memory.root')->orderBy('id')->get() as $root) {
            if (isset($converted[$root->actor_id])) {
                continue;
            }

            $data = json_decode($root->data, true);

            $work = [
                'toolUses' => $data['toolUses'] ?? 0,
                'wasStopRefused' => $data['wasStopRefused'] ?? false,
            ];

            $children[] = $this->childOf($root, 'memory.work', $work, $tops);
            $children[] = $this->childOf($root, 'memory.marks', ['highestPercentPassed' => $data['highestPercentPassed'] ?? 0], $tops);

            if ($data['isWeighingDue'] ?? false) {
                $weigh = [
                    'weighedIds' => $data['weighedIds'] ?? [],
                    'isDone' => false,
                ];

                $children[] = $this->childOf($root, 'memory.weigh', $weigh, $tops);
            }
        }

        foreach (array_chunk($children, 100) as $chunk) {
            $this->frames()->insert($chunk);
        }

        $this->frames()->where('type', 'memory.root')->update(['data' => '{}']);
    }

    /**
     * A query of every actor's frames.
     */
    private function frames(): Builder
    {
        return DB::table('actor_frames');
    }

    /**
     * A new frame of the type on top of the parent's stack, as the parent's child.
     *
     * @param  stdClass  $parent
     * @param  string  $type
     * @param  array<string, mixed>  $values
     * @param  array<array-key, int>  $tops  the highest depth of each actor's stack, raised for each frame put on top
     * @return array<string, mixed>
     */
    private function childOf(stdClass $parent, string $type, array $values, array &$tops): array
    {
        $tops[$parent->actor_id]++;

        return [
            'id' => (string) Str::ulid(),
            'actor_id' => $parent->actor_id,
            'depth' => $tops[$parent->actor_id],
            'type' => $type,
            'data' => json_encode($values, JSON_THROW_ON_ERROR),
            'parent_id' => $parent->id,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
};
