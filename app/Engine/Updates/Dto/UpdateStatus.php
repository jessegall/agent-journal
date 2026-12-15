<?php

declare(strict_types=1);

namespace App\Engine\Updates\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Updates\Enums\UpdateResult;
use App\Engine\Updates\Enums\VersionStatus;
use PhpOption\None;
use PhpOption\Option;

/**
 * What the host updater last wrote about the journal's version: the commit that runs, the newest commit of its branch,
 * whether an update runs now and how the last one went.
 */
final class UpdateStatus extends JournalDto
{
    /**
     * What the updater writes for a commit it could not read.
     */
    private const string UNKNOWN_COMMIT = 'unknown';

    /**
     * What the updater writes while an update runs.
     */
    private const string RUNNING = 'yes';

    /**
     * @param  Option<string>  $installed
     * @param  Option<string>  $newest
     * @param  bool  $isRunning
     * @param  Option<UpdateResult>  $result
     */
    public function __construct(
        public readonly Option $installed,
        public readonly Option $newest,
        public readonly bool $isRunning,
        public readonly Option $result,
    ) {}

    /**
     * The status the updater wrote, one name=value line each.
     */
    public static function ofStatusFile(string $text): self
    {
        $values = self::valuesOf($text);
        $installed = self::commitAt($values, 'installed');
        $newest = self::commitAt($values, 'newest');
        $running = Option::fromArraysValue($values, 'running')->select(self::RUNNING);
        $result = Option::fromArraysValue($values, 'result')->flatMap(self::resultOf(...));

        return new self($installed, $newest, $running->isDefined(), $result);
    }

    /**
     * The status before the updater wrote one: only the commit the installer wrote down, if any.
     *
     * @param  Option<string>  $installed
     * @return self
     */
    public static function ofInstalled(Option $installed): self
    {
        return new self($installed->filter(self::isKnownCommit(...)), None::create(), false, None::create());
    }

    /**
     * Where the version stands: an update running, the last one failed, a newer commit waiting, or else up to date.
     */
    public function state(): VersionStatus
    {
        if ($this->isRunning) {
            return VersionStatus::Updating;
        }

        if ($this->result->select(UpdateResult::Failed)->isDefined()) {
            return VersionStatus::Failed;
        }

        if ($this->newest->filterNot($this->isInstalled(...))->isDefined()) {
            return VersionStatus::NewerReady;
        }

        return VersionStatus::UpToDate;
    }

    /**
     * The values of the file by their names.
     *
     * @param  string  $text
     * @return array<string, string>
     */
    private static function valuesOf(string $text): array
    {
        $values = [];
        $lines = explode("\n", trim($text));

        foreach ($lines as $line) {
            $pair = explode('=', $line, 2);
            $isNameAndValue = count($pair) === 2;

            if ($isNameAndValue) {
                $values[$pair[0]] = trim($pair[1]);
            }
        }

        return $values;
    }

    /**
     * The commit under the name; none when the updater wrote none or could not read it.
     *
     * @param  array<string, string>  $values
     * @param  string  $name
     * @return Option<string>
     */
    private static function commitAt(array $values, string $name): Option
    {
        return Option::fromArraysValue($values, $name)->filter(self::isKnownCommit(...));
    }

    /**
     * Whether the text names a commit.
     */
    private static function isKnownCommit(string $commit): bool
    {
        return $commit !== '' && $commit !== self::UNKNOWN_COMMIT;
    }

    /**
     * The result the text names; none for an empty one.
     *
     * @param  string  $result
     * @return Option<UpdateResult>
     */
    private static function resultOf(string $result): Option
    {
        return Option::fromValue(UpdateResult::tryFrom($result));
    }

    /**
     * Whether the commit is the one that runs.
     */
    private function isInstalled(string $commit): bool
    {
        return $this->installed->select($commit)->isDefined();
    }
}
