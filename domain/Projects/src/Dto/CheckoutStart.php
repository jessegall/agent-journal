<?php

declare(strict_types=1);

namespace Domain\Projects\Dto;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * Where a checkout starts: its commit and its branch, each when it has one, and whether newer commits may be missing.
 */
final class CheckoutStart extends JournalData
{
    private const string COMMIT = 'commit ';

    private const string BRANCH = 'branch ';

    /**
     * The line of a repository whose remote could not be read.
     */
    private const string UNREAD = 'unread-remote';

    /**
     * The line of a repository in which the checkout has Git settings of its own.
     */
    private const string SETTINGS = 'settings-ready';

    /**
     * What the line with the bytes of a new worktree starts with.
     */
    private const string SIZE = 'size ';

    /**
     * @param  Option<string>  $commit  none for a folder without a commit yet
     * @param  Option<string>  $branch  none for a checkout that is on no branch
     * @param  bool  $isRemoteUnread  whether its remote could not be read, so it starts from the commits that were here
     * @param  bool  $hasSettings  whether the checkout has Git settings of its own in its repository
     * @param  Option<int>  $bytes  the room a new worktree takes; none for any other checkout
     */
    public function __construct(
        public readonly Option $commit = new None(),
        public readonly Option $branch = new None(),
        public readonly bool $isRemoteUnread = false,
        public readonly bool $hasSettings = false,
        public readonly Option $bytes = new None(),
    ) {}

    /**
     * The same start, of which it is known whether Git settings were laid out for it.
     */
    public function withSettings(bool $hasSettings): self
    {
        return new self($this->commit, $this->branch, $this->isRemoteUnread, $hasSettings);
    }

    /**
     * The start at a commit that is known already.
     */
    public static function atCommit(string $commit): self
    {
        return new self(new Some($commit));
    }

    /**
     * The start the checkout script printed, one "commit" and one "branch" line, one for a remote it
     * could not read and one for settings it laid out.
     */
    public static function fromReport(string $report): self
    {
        $lines = explode("\n", $report);

        return new self(
            self::valueAfter($lines, self::COMMIT),
            self::valueAfter($lines, self::BRANCH),
            in_array(self::UNREAD, $lines, true),
            in_array(self::SETTINGS, $lines, true),
            self::valueAfter($lines, self::SIZE)->map(intval(...)),
        );
    }

    /**
     * The same start, of which newer commits may be missing.
     */
    public function withUnreadRemote(): self
    {
        return clone ($this, ['isRemoteUnread' => true]);
    }

    /**
     * The branch with the commit it stands on; none when either is missing.
     *
     * @return Option<array{string, string}>
     */
    public function branchWithCommit(): Option
    {
        foreach ($this->branch as $branch) {
            foreach ($this->commit as $commit) {
                return new Some([$branch, $commit]);
            }
        }

        return new None();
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
