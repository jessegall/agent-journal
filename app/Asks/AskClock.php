<?php

declare(strict_types=1);

namespace App\Asks;

use App\Asks\Enums\CoreAskType;
use App\Models\Asks\Ask;
use App\Models\Asks\AskLevel;
use Carbon\CarbonImmutable;

/**
 * Decides which asks are due: each holder answers its queue in order, questions and stuck asks first, then the oldest.
 * The ask in hand runs on its allowance from when the holder became free and the next waits from its deadline; an ask
 * past its lifetime is always due.
 */
final readonly class AskClock
{
    /**
     * The most open levels one pass weighs.
     */
    private const int SCAN_LIMIT = 200;

    public function __construct(private AskTypeRegistry $types) {}

    /**
     * The current levels whose ask is due, the longest overdue first.
     *
     * @return list<AskLevel>
     */
    public function dueLevels(CarbonImmutable $now, int $limit): array
    {
        $levels = AskLevel::findUnansweredCurrent(self::SCAN_LIMIT);
        $asks = Ask::findOpenByIds(array_values(array_unique(array_map(fn (AskLevel $level) => $level->ask_id, $levels))));
        $answerTimes = AskLevel::resolveLastAnswerTimes();
        $deadlines = [];

        foreach ($this->queues($levels, $asks) as $holderKey => $queue) {
            $free = $answerTimes[$holderKey] ?? null;
            $answeringDeadline = null;

            foreach ($queue as $level) {
                $ask = $asks[$level->ask_id];

                $start = max([$level->accepted_at, ...array_filter([$free, $answeringDeadline])]);

                $deadline = $start->add($this->types->get($ask->type_key)->allowance());
                $answeringDeadline ??= $deadline;

                if ($deadline <= $now || $ask->hasOutlived($now)) {
                    $deadlines[$level->id] = [
                        $deadline,
                        $level,
                    ];
                }
            }
        }

        usort($deadlines, fn (array $first, array $second) => $first[0] <=> $second[0]);

        return array_slice(array_map(fn (array $due) => $due[1], $deadlines), 0, $limit);
    }

    /**
     * The levels of each holder in the order the holder answers them.
     *
     * @param  list<AskLevel>  $levels
     * @param  array<string, Ask>  $asks
     * @return array<string, list<AskLevel>>
     */
    private function queues(array $levels, array $asks): array
    {
        $queues = [];

        foreach ($levels as $level) {
            if (array_key_exists($level->ask_id, $asks)) {
                $queues[$level->holderKey][] = $level;
            }
        }

        return array_map(function (array $queue): array {
            usort($queue, fn (AskLevel $first, AskLevel $second) => self::place($first) <=> self::place($second));

            return $queue;
        }, $queues);
    }

    /**
     * Where the level stands in its holder's queue: urgent types first, then the oldest, then by id.
     *
     * @return array{int, CarbonImmutable, string}
     */
    private static function place(AskLevel $level): array
    {
        $urgentKeys = CoreAskType::urgentKeys();

        return [
            in_array($level->type_key, $urgentKeys, true) ? 0 : 1,
            $level->accepted_at,
            $level->id,
        ];
    }
}
