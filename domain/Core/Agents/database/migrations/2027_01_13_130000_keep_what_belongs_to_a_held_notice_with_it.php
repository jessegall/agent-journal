<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * A held notice was kept in three lists by its source: the text, the inbox and the version. Each notice holds its own.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->rewrite(static function (array $data): array {
            $notices = [];

            foreach ($data['heldNotices'] ?? [] as $source => $text) {
                $notices[$source] = [
                    'text' => $text,
                    'inboxId' => $data['heldInboxIds'][$source] ?? null,
                    'version' => $data['heldVersions'][$source] ?? null,
                ];
            }

            return ['heldNotices' => $notices, 'wakeSentAt' => $data['wakeSentAt'] ?? null];
        });
    }

    public function down(): void
    {
        $this->rewrite(static function (array $data): array {
            $notices = $data['heldNotices'] ?? [];

            return [
                'heldNotices' => array_map(static fn (array $notice): string => $notice['text'], $notices),
                'heldInboxIds' => array_filter(array_map(static fn (array $notice) => $notice['inboxId'], $notices)),
                'heldVersions' => array_filter(array_map(static fn (array $notice) => $notice['version'], $notices)),
                'wakeSentAt' => $data['wakeSentAt'] ?? null,
            ];
        });
    }

    /**
     * Writes every stored frame of held notices anew.
     *
     * @param  Closure(array<string, mixed>): array<string, mixed>  $rewritten
     */
    private function rewrite(Closure $rewritten): void
    {
        foreach ($this->frames()->get(['id', 'data']) as $frame) {
            $data = $rewritten((array) json_decode($frame->data, true));

            $this->frames()->where('id', $frame->id)->update(['data' => json_encode($data)]);
        }
    }

    private function frames(): Builder
    {
        return DB::table('actor_frames')->where('type', 'agents.held_notices');
    }
};
