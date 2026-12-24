<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Which findings of a check run are read: those of some rules, of one folder, in files with some words in their path, in
 * some files or folders, in some files alone, and only the new ones; each that is left out narrows nothing.
 */
final readonly class FindingFilter
{
    /**
     * @param  list<string>  $rules  none for every rule
     * @param  bool  $isNew  only those the check before it did not find
     * @param  Option<string>  $folder  as the findings are counted by it
     * @param  Option<string>  $name  a part of the path
     * @param  Option<list<string>>  $places  files, and folders with all in them
     * @param  Option<list<string>>  $files
     */
    public function __construct(
        public array $rules = [],
        public bool $isNew = false,
        public Option $folder = new None(),
        public Option $name = new None(),
        public Option $places = new None(),
        public Option $files = new None(),
    ) {}

    /**
     * The same filter for the findings of every rule.
     */
    public function withEveryRule(): self
    {
        return clone ($this, ['rules' => []]);
    }

    /**
     * The same filter for the findings of the rule alone.
     */
    public function withRule(string $rule): self
    {
        return clone ($this, ['rules' => [$rule]]);
    }

    /**
     * The same filter for the findings in every folder.
     */
    public function withEveryFolder(): self
    {
        return clone ($this, ['folder' => new None()]);
    }

    /**
     * The same filter for the new findings alone.
     */
    public function withNew(): self
    {
        return clone ($this, ['isNew' => true]);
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

    /**
     * The one rule it is narrowed to; none for more of them or for every rule.
     *
     * @return Option<string>
     */
    public function onlyRule(): Option
    {
        if (count($this->rules) !== 1) {
            return new None();
        }

        return Option::fromArraysValue($this->rules, 0);
    }

    /**
     * Whether it narrows the findings by where they are or by being new, which the counts of gone findings cannot follow.
     */
    public function isNarrowedInRule(): bool
    {
        return $this->isNew || $this->folder->isDefined() || $this->name->isDefined();
    }
}
