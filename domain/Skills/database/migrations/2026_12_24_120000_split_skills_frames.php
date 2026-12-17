<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Moves the skills an agent still had to read, with its tool count, from the skills root into a reading state beside
     * it.
     */
    public function up(): void
    {
        $tops = $this->frames()->groupBy('actor_id')->selectRaw('actor_id, max(depth) as top')->pluck('top', 'actor_id')->all();
        $children = [];

        foreach ($this->frames()->where('type', 'skills.root')->orderBy('id')->get() as $root) {
            $data = json_decode($root->data, true);
            $unreadIds = array_values(array_diff($data['requiredSkillIds'] ?? [], $data['readSkillIds'] ?? []));

            if ($unreadIds !== []) {
                $reading = [
                    'unreadIds' => $unreadIds,
                    'toolUses' => $data['toolUses'] ?? 0,
                ];

                $children[] = $this->childOf($root, 'skills.read', $reading, $tops);
            }
        }

        foreach (array_chunk($children, 100) as $chunk) {
            $this->frames()->insert($chunk);
        }

        $this->frames()->where('type', 'skills.root')->update(['data' => '{}']);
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
