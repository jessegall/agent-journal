<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use stdClass;

return new class extends Migration
{
    /**
     * The checks of an agent's changes move from the profile's root state to a state of their own beside it: a root that
     * had changes gets that state with the commands that passed and the stops it refused.
     */
    public function up(): void
    {
        $roots = $this->frames()->where('type', 'profiles.root')->get();
        $tops = $this->frames()->groupBy('actor_id')->selectRaw('actor_id, max(depth) as top')->pluck('top', 'actor_id');
        $checks = [];

        foreach ($roots as $root) {
            $data = json_decode($root->data, true);

            if ($data['hasChanges'] ?? false) {
                $checks[] = $this->checksOf($root, $data, $tops[$root->actor_id] + 1);
            }
        }

        $this->frames()->insert($checks);

        DB::statement("update actor_frames set data = (data::jsonb - 'hasChanges' - 'passed' - 'refusedStops')::json where type = 'profiles.root'");
    }

    /**
     * A query of every actor's frames.
     */
    private function frames(): Builder
    {
        return DB::table('actor_frames');
    }

    /**
     * The frame of the checks of the root's changes, on top of its actor's stack, as a child of the root.
     *
     * @param  stdClass  $root
     * @param  array<string, mixed>  $data
     * @param  int  $depth
     * @return array<string, mixed>
     */
    private function checksOf(stdClass $root, array $data, int $depth): array
    {
        $checks = [
            'passed' => $data['passed'] ?? [],
            'refusedStops' => $data['refusedStops'] ?? 0,
            'done' => false,
        ];

        return [
            'id' => (string) Str::ulid(),
            'actor_id' => $root->actor_id,
            'depth' => $depth,
            'type' => 'profiles.check_changes',
            'data' => json_encode($checks),
            'parent_id' => $root->id,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
};
