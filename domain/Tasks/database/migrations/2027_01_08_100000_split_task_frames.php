<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Moves pending handouts, stop refusals and edit counts from the task root to its child states.
     */
    public function up(): void
    {
        foreach ($this->frames()->where('type', 'tasks.root')->lazyById() as $root) {
            $data = json_decode($root->data, true, flags: JSON_THROW_ON_ERROR);
            $children = $this->childrenOf($data);

            if ($children === []) {
                continue;
            }

            $depth = $this->frames()->where('actor_id', $root->actor_id)->max('depth');

            foreach ($children as $type => $values) {
                $depth++;

                $this->frames()->insert($this->frameOf($root, $depth, $type, $values));
            }
        }

        DB::statement(<<<'SQL'
            update actor_frames
            set data = (data::jsonb - 'needsNextTask' - 'hasWorkedSinceOpenTaskNudge'
                - 'refusedFor' - 'edits' - 'subagentEdits')::json
            where type = 'tasks.root'
            SQL);
    }

    /**
     * The child states that had progress in the old root.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, array<string, mixed>>
     */
    private function childrenOf(array $data): array
    {
        $children = [];
        $edits = $data['edits'] ?? 0;
        $subagentEdits = $data['subagentEdits'] ?? [];

        if ($edits !== 0 || $subagentEdits !== []) {
            $children['tasks.log'] = [
                'edits' => $edits,
                'subagentEdits' => $subagentEdits,
            ];
        }

        $needsNextTask = $data['needsNextTask'] ?? false;
        $hasWorked = $data['hasWorkedSinceOpenTaskNudge'] ?? true;
        $refusedFor = $hasWorked ? null : ($data['refusedFor'] ?? null);

        if ($needsNextTask || $refusedFor) {
            $children['tasks.next'] = [
                'needsNextTask' => $needsNextTask,
                'refusedFor' => $refusedFor,
            ];
        }

        return $children;
    }

    /**
     * A child frame at the given depth above its parent's existing stack.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function frameOf(stdClass $root, int $depth, string $type, array $values): array
    {
        return [
            'id' => (string) Str::ulid(),
            'actor_id' => $root->actor_id,
            'depth' => $depth,
            'type' => $type,
            'data' => json_encode($values, JSON_THROW_ON_ERROR),
            'parent_id' => $root->id,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }

    /**
     * The query used to read and update the actor stacks during the upgrade.
     */
    private function frames(): Builder
    {
        return DB::table('actor_frames');
    }
};
