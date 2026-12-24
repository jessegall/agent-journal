<?php

declare(strict_types=1);

namespace Domain\Plugins\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Support\Str;

/**
 * One rule of a checker, as its plugin describes it: its name, what it means, how a finding is repaired, the skill that
 * teaches the repair, and an example of code that breaks it and of code that keeps it.
 */
final readonly class RuleDescription
{
    /**
     * @param  string  $code  the id the checker reports it under
     * @param  string  $name
     * @param  Option<string>  $meaning
     * @param  Option<string>  $repair
     * @param  Option<RuleSkill>  $skill
     * @param  Option<string>  $wrong
     * @param  Option<string>  $right
     */
    public function __construct(
        public string $code,
        public string $name,
        public Option $meaning = new None(),
        public Option $repair = new None(),
        public Option $skill = new None(),
        public Option $wrong = new None(),
        public Option $right = new None(),
    ) {}

    /**
     * A rule its plugin does not describe, named after its id.
     */
    public static function undescribed(string $code): self
    {
        return new self($code, Str::ucfirst(str_replace('-', ' ', $code)));
    }
}
