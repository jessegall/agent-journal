<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Where a checkout starts: its commit and its branch, each when it has one.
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
     * @param  Option<string>  $commit  none for a folder without a commit yet
     * @param  Option<string>  $branch  none for a checkout that is on no branch
     */
    public function __construct(
        public readonly Option $commit = new None(),
        public readonly Option $branch = new None(),
    ) {}

    /**
     * The start the checkout script printed, one "commit" and one "branch" line.
     */
    public static function fromReport(string $report): self
    {
        $lines = explode("\n", $report);

        return new self(self::valueAfter($lines, self::COMMIT), self::valueAfter($lines, self::BRANCH));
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
