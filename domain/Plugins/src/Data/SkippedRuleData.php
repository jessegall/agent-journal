<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;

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
     * @param  Option<string>  $detail  what the checker said about a rule that stopped
     */
    public function __construct(
        public readonly Option $rule,
        public readonly Option $file,
        public readonly Option $reason,
        public readonly Option $detail = new None(),
    ) {}

    /**
     * The most characters kept of what the checker wrote about a rule.
     */
    private const int DETAIL_LIMIT = 300;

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
     * The same, with why it stopped, when the errors of the checker say that of this rule.
     */
    public function explainedBy(string $errors): self
    {
        foreach ($this->rule as $rule) {
            $line = '/^⚠ '.preg_quote($rule, '/').' (?:was stopped|failed) .*?everything else still ran: (.*)$/mu';
            $said = Option::fromValue(Str::match($line, $errors))->filter(filled(...));

            foreach ($said as $why) {
                return clone ($this, ['detail' => new Some(Str::limit($why, self::DETAIL_LIMIT))]);
            }
        }

        return $this;
    }

    /**
     * Its file, rule and reason together, which no other one left out has.
     */
    public function identity(): string
    {
        return implode("\n", [$this->file->getOrElse(''), $this->rule->getOrElse(''), $this->reason->getOrElse('')]);
    }

    /**
     * Whether no rule at all looked at the file; a run of before the rules had a common name names none.
     */
    public function isWholeFile(): bool
    {
        return $this->file->isDefined() && $this->isEveryRule();
    }

    /**
     * Whether no single rule is named.
     */
    private function isEveryRule(): bool
    {
        return $this->rule->isEmpty() || $this->rule->isSameAs(new Some(self::EVERY_RULE));
    }

    /**
     * Whether the check meant to look with it: at a file, or everywhere until the rule stopped.
     */
    public function isMissed(): bool
    {
        return $this->file->isDefined() || $this->reason->isSameAs(new Some(self::RULE_STOPPED));
    }
}
