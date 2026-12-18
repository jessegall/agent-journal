<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Moves what the agent's root, messages and shell line states held into the small states beside them: the journal's
     * text, held notices and commands to classify; a stop the root kept and the messages of a running turn are dropped.
     */
    public function up(): void
    {
        $tops = $this->frames()->groupBy('actor_id')->selectRaw('actor_id, max(depth) as top')->pluck('top', 'actor_id')->all();
        $published = $this->frames()->where('type', 'agents.published_text')->pluck('actor_id')->flip()->all();
        $children = [];

        foreach ($this->frames()->where('type', 'agents.root')->orderBy('id')->get() as $root) {
            $data = json_decode($root->data, true);

            if (! isset($published[$root->actor_id])) {
                $digest = array_intersect_key($data, ['sentTextDigest' => true]);

                $children[] = $this->childOf($root, 'agents.published_text', $digest, $tops);
            }

            if (($data['heldNotices'] ?? []) !== []) {
                $held = [
                    'heldNotices' => $data['heldNotices'],
                    'heldInboxIds' => $data['heldInboxIds'] ?? [],
                    'isWakeSent' => $data['isHeldWorkAnnounced'] ?? false,
                ];

                $children[] = $this->childOf($root, 'agents.held_notices', $held, $tops);
            }
        }

        foreach ($this->frames()->where('type', 'agents.shell_line')->orderBy('id')->get() as $shell) {
            $data = json_decode($shell->data, true);
            $unclassified = $data['unclassified'] ?? [];

            if ($unclassified !== []) {
                $classify = [
                    'unclassified' => $unclassified,
                    'toolUses' => $data['toolUses'] ?? 0,
                    'unannounced' => array_values(array_intersect($data['unannounced'] ?? [], $unclassified)),
                ];

                $children[] = $this->childOf($shell, 'agents.classify_commands', $classify, $tops);
            }
        }

        foreach (array_chunk($children, 100) as $chunk) {
            $this->frames()->insert($chunk);
        }

        $this->frames()->whereIn('type', [
            'agents.root',
            'agents.messages',
            'agents.shell_line',
        ])->update(['data' => '{}']);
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
