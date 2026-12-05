<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A session's turn state keeps the turn it claimed as one value: its request, the texts it carries and whether it
 * was delivered, which each stored turn frame held as three values of its own.
 */
return new class extends Migration
{
    private const string TURN_TYPE = 'core.sessions.turn';

    public function up(): void
    {
        $stacks = DB::table('agent_stacks')->select(['id', 'frames'])->lazyById(100);

        foreach ($stacks as $stack) {
            $stored = (string) $stack->frames;

            if (! str_contains($stored, self::TURN_TYPE)) {
                continue;
            }

            $frames = json_decode($stored, true, flags: JSON_THROW_ON_ERROR);
            $frames['frames'] = array_map($this->folded(...), $frames['frames']);
            $encoded = json_encode($frames, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

            DB::table('agent_stacks')->where('id', $stack->id)->update(['frames' => $encoded]);
        }
    }

    /**
     * @param  array<string, mixed>  $frame
     * @return array<string, mixed>
     */
    private function folded(array $frame): array
    {
        if ($frame['typeKey'] !== self::TURN_TYPE) {
            return $frame;
        }

        $values = $frame['values'];
        $request = $values['attempt'] ?? null;
        $claimed = [
            'request' => $request,
            'texts' => $values['attemptTexts'] ?? [],
            'isDelivered' => $values['isAttemptDelivered'] ?? false,
        ];
        unset($values['attempt'], $values['attemptTexts'], $values['isAttemptDelivered']);
        $values['claimed'] = $request === null ? null : $claimed;
        $frame['values'] = $values;

        return $frame;
    }
};
