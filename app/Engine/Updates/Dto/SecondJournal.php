<?php

declare(strict_types=1);

namespace App\Engine\Updates\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;

/**
 * Another complete journal that runs on the machine of this one: its name in Docker, its folder and how long it runs.
 */
final class SecondJournal extends JournalDto
{
    /**
     * The fields of one line of the report.
     */
    private const int FIELD_COUNT = 3;

    public function __construct(
        public readonly string $name,
        public readonly string $folder,
        public readonly string $runningFor,
    ) {}

    /**
     * Whether it was left behind: it stands in a folder of agents, beside the copies of projects or in a temporary one,
     * and runs for two days or longer. Docker counts in hours until then. One in any other folder is there on purpose.
     */
    public function isLeftBehind(string $copiesFolder): bool
    {
        return Str::contains($this->folder, '/'.dirname($copiesFolder).'/')
            && Str::contains($this->runningFor, [' days', ' weeks', ' months', ' years']);
    }

    /**
     * The journal one tab-separated line of the report holds; none for a line that lacks a field.
     *
     * @param  string  $line
     * @return Option<self>
     */
    public static function ofLine(string $line): Option
    {
        $fields = explode("\t", $line);

        if (count($fields) < self::FIELD_COUNT) {
            return None::create();
        }

        return new Some(new self($fields[0], $fields[1], $fields[2]));
    }
}
