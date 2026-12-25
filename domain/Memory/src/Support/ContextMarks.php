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
     * The highest mark a context this full reached; 0 when it reached none.
     *
     * @param  int  $percent
     * @param  Option<int>  $window  how many tokens the context holds when it is full; every mark counts without it
     * @return int
     */
    public function reachedAt(int $percent, Option $window = new None()): int
    {
        $marks = $window->map($this->spacedIn(...))->getOrCall($this->chosen(...));
        $reached = array_filter($marks, static fn (int $mark): bool => $mark <= $percent);

        return max([0, ...$reached]);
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

    /**
     * The chosen marks without each one that comes too few tokens after the one before it.
     *
     * @param  int  $window
     * @return list<int>
     */
    private function spacedIn(int $window): array
    {
        $gap = $this->settings->numberOf(MemoryRootState::TOKENS_BETWEEN_MARKS);
        $spaced = [];

        foreach ($this->chosen() as $mark) {
            $isFirst = $spaced === [];
            $tokensAfterLast = ($mark - max([0, ...$spaced])) * $window / 100;

            if ($isFirst || $tokensAfterLast >= $gap) {
                $spaced[] = $mark;
            }
        }

        return $spaced;
    }
}
