<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The answer an agent owes during its turn and the one it owes at the end of one were the same state with a mark. Each is
 * a state of its own.
 */
return new class extends Migration
{
    private const string AT_END = 'agents.reply_to_message';

    private const string DURING_TURN = 'agents.reply_during_turn';

    public function up(): void
    {
        $this->rewrite(self::AT_END, static function (array $data): array {
            $isUrgent = $data['isUrgent'] ?? false;

            unset($data['isUrgent']);

            if ($isUrgent) {
                return [self::DURING_TURN, $data];
            }

            unset($data['isAnnounced'], $data['toolUses'], $data['notifiedAtToolUses']);

            return [self::AT_END, $data];
        });
    }

    public function down(): void
    {
        $this->rewrite(self::DURING_TURN, static fn (array $data): array => [
            self::AT_END,
            [
                ...$data,
                'isUrgent' => true,
            ],
        ]);
    }

    /**
     * Writes every stored frame of the type anew, each with the type and the data it is given.
     *
     * @param  string  $type
     * @param  Closure(array<string, mixed>): array{string, array<string, mixed>}  $rewritten
     */
    private function rewrite(string $type, Closure $rewritten): void
    {
        foreach ($this->frames()->where('type', $type)->get(['id', 'data']) as $frame) {
            [$newType, $data] = $rewritten((array) json_decode($frame->data, true));

            $this->frames()->where('id', $frame->id)->update([
                'type' => $newType,
                'data' => json_encode($data),
            ]);
        }
    }

    private function frames(): Builder
    {
        return DB::table('actor_frames');
    }
};
