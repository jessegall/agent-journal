<?php

declare(strict_types=1);

namespace App\Engine\Drivers\CleanUp\Reasons;

use App\Engine\Drivers\CleanUp\Contracts\CleanUpReason;
use App\Engine\Options\Option;
use Override;

/**
 * Commits whose change is on no other branch.
 */
final readonly class UnmergedCommitReason implements CleanUpReason
{
    /**
     * The most of them the text names; it always says how many there are.
     */
    private const int NAMED_LIMIT = 10;

    /**
     * @param  list<string>  $subjects  those of the newest
     * @param  int  $count  how many there are
     */
    private function __construct(public array $subjects, public int $count) {}

    /**
     * The commits as a reason; none when there are none.
     *
     * @param  list<string>  $subjects  those of the newest
     * @param  int  $count  how many there are
     * @return Option<self>
     */
    public static function of(array $subjects, int $count): Option
    {
        return Option::when($count > 0, new self($subjects, $count));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function text(): string
    {
        return trans_choice('core.engine.drivers.clean_up.unmerged_commits', $this->count, [
            'subjects' => implode(', ', array_slice($this->subjects, 0, self::NAMED_LIMIT)),
        ]);
    }
}
