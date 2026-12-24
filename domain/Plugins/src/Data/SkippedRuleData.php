<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * A rule a check did not look with, at one file or at all of them, and why.
 */
final class SkippedRuleData extends JournalData
{
    /**
     * The rule that stands for all of them, on a file none of them looked at.
     */
    public const string EVERY_RULE = 'every-rule';

    /**
     * The reason of a rule that stopped, which left it unjudged although it meant to look.
     */
    private const string RULE_STOPPED = 'rule-failed';

    /**
     * @param  Option<string>  $rule
     * @param  Option<string>  $file  none for a rule left out for every file
     * @param  Option<string>  $reason
     */
    public function __construct(
        public readonly Option $rule = new None(),
        public readonly Option $file = new None(),
        public readonly Option $reason = new None(),
    ) {}

    /**
     * The file no rule looked at.
     */
    public static function ofFile(string $path, string $reason): self
    {
        return self::from([
            'rule' => self::EVERY_RULE,
            'file' => $path,
            'reason' => $reason,
        ]);
    }

    /**
     * The rule left out for every file.
     */
    public static function ofRule(string $rule, string $reason): self
    {
        return self::from([
            'rule' => $rule,
            'reason' => $reason,
        ]);
    }

    /**
     * What tells it from the others that were left out.
     */
    public function identity(): string
    {
        return implode("\n", [
            $this->file->getOrElse(''),
            $this->rule->getOrElse(''),
            $this->reason->getOrElse(''),
        ]);
    }

    /**
     * Whether no rule at all looked at the file; a run of before the rules had a common name names none.
     */
    public function isWholeFile(): bool
    {
        $isEveryRule = $this->rule->isEmpty() || $this->rule->isSameAs(new Some(self::EVERY_RULE));

        return $this->file->isDefined() && $isEveryRule;
    }

    /**
     * Whether the check meant to look with it: at a file, or everywhere until the rule stopped.
     */
    public function isMissed(): bool
    {
        return $this->file->isDefined() || $this->reason->isSameAs(new Some(self::RULE_STOPPED));
    }
}
