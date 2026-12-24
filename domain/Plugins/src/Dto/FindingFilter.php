<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Which findings of a check run are read: those of one rule, of one folder, in some files or folders, and in some files
 * alone; each that is none narrows nothing.
 */
final readonly class FindingFilter
{
    /**
     * @param  Option<string>  $rule
     * @param  Option<string>  $folder  as the findings are counted by it
     * @param  Option<list<string>>  $places  files, and folders with all in them
     * @param  Option<list<string>>  $files
     */
    public function __construct(
        public Option $rule = new None(),
        public Option $folder = new None(),
        public Option $places = new None(),
        public Option $files = new None(),
    ) {}

    /**
     * The same filter for the findings of every rule.
     */
    public function withEveryRule(): self
    {
        return clone ($this, ['rule' => new None()]);
    }

    /**
     * The same filter for the findings in every folder.
     */
    public function withEveryFolder(): self
    {
        return clone ($this, ['folder' => new None()]);
    }

    /**
     * The same filter for the findings in these files alone.
     *
     * @param  Option<list<string>>  $files  none for every file
     * @return self
     */
    public function withFiles(Option $files): self
    {
        return clone ($this, ['files' => $files]);
    }
}
