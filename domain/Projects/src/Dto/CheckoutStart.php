<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Exceptions\ProjectRefused;

/**
 * Where a checkout starts: its commit, and its branch when it is on one.
 */
final class CheckoutStart extends JournalDto
{
    /**
     * The commit.
     */
    private const string COMMIT = 'commit ';

    /**
     * The branch.
     */
    private const string BRANCH = 'branch ';

    /**
     * @param  string  $commit
     * @param  Option<string>  $branch  none for a checkout that is on no branch
     */
    public function __construct(
        public readonly string $commit,
        public readonly Option $branch = new None(),
    ) {}

    /**
     * The start the checkout script printed, one "commit" and one "branch" line; refused when it printed no commit.
     */
    public static function fromReport(string $report): self
    {
        $lines = explode("\n", $report);
        $commit = self::valueAfter($lines, self::COMMIT)->getOrThrow(ProjectRefused::checkoutNotPrepared());

        return new self($commit, self::valueAfter($lines, self::BRANCH));
    }

    /**
     * The rest of the first line that starts with the prefix; none when no line does or the rest is empty.
     *
     * @param  list<string>  $lines
     * @param  string  $prefix
     * @return Option<string>
     */
    private static function valueAfter(array $lines, string $prefix): Option
    {
        foreach ($lines as $line) {
            if (str_starts_with($line, $prefix)) {
                $value = trim(substr($line, strlen($prefix)));

                return Option::fromValue($value);
            }
        }

        return new None();
    }
}
