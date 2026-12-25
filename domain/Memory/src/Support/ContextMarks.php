<?php

declare(strict_types=1);

namespace Domain\Memory\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Settings\Contracts\Settings;
use Domain\Memory\States\MemoryRootState;

/**
 * How full a context is when its agent has to write down what it must still know. In a small context two marks may lie
 * so close that the higher one comes too late: it is left out, so the agent has room left to write.
 */
final readonly class ContextMarks
{
    public function __construct(private Settings $settings) {}

    /**
     * The highest mark the user chose that a context this full passed; 0 when it passed none.
     */
    public function chosenAt(int $percent): int
    {
        $passed = array_filter($this->chosen(), static fn (int $mark): bool => $mark <= $percent);

        return max([0, ...$passed]);
    }

    /**
     * Whether the mark comes too few tokens after the one the agent was given last. Without one, or without a known size,
     * no mark comes too soon.
     *
     * @param  int  $given  the mark given last; 0 for none
     * @param  int  $mark
     * @param  Option<int>  $window  how many tokens the context holds when it is full
     * @return bool
     */
    public function isTooSoonAfter(int $given, int $mark, Option $window = new None()): bool
    {
        if ($given === 0) {
            return false;
        }

        $gap = $this->settings->numberOf(MemoryRootState::TOKENS_BETWEEN_MARKS);

        return $window->map(static fn (int $tokens): float|int => ($mark - $given) * $tokens / 100)
            ->filter(static fn (float|int $tokensBetween): bool => $tokensBetween < $gap)
            ->isDefined();
    }

    /**
     * The marks the user chose, from low to high.
     *
     * @return list<int>
     */
    private function chosen(): array
    {
        $marks = array_filter(
            $this->settings->listOf(MemoryRootState::WEIGH_AT_CONTEXT_PERCENTS),
            static fn (int $mark): bool => $mark > 0,
        );

        sort($marks);

        return $marks;
    }
}
