<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalDto;

/**
 * Where a checkout starts: its commit and its branch, both empty for a folder without Git.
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

    public function __construct(
        public readonly string $commit,
        public readonly string $branch,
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
     * The rest of the first line that starts with the prefix; empty when none does.
     *
     * @param  list<string>  $lines
     * @param  string  $prefix
     * @return string
     */
    private static function valueAfter(array $lines, string $prefix): string
    {
        foreach ($lines as $line) {
            if (str_starts_with($line, $prefix)) {
                return trim(substr($line, strlen($prefix)));
            }
        }

        return '';
    }
}
