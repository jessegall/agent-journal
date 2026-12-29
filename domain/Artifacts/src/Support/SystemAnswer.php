<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use Domain\Artifacts\Dto\SystemInForce;

/**
 * The design system an agent draws with: its values and components, marked as from outside, and its rules only once a
 * person approved them.
 */
final readonly class SystemAnswer
{
    public function __construct(private SystemDigest $digest) {}

    /**
     * @param  SystemInForce  $found
     * @return array<string, mixed>
     */
    public function of(SystemInForce $found): array
    {
        $answer = [
            'id' => $found->system->id,
            'title' => $found->system->title,
            'version' => $found->version,
            'countsBecause' => $this->becausePrompt($found),
            'from' => $this->fromOutsidePrompt(),
            ...$this->digest->of($found->system, $found->version),
        ];

        if (! $found->withRules) {
            return [
                ...$answer,
                'rules' => $this->noRulesPrompt(),
            ];
        }

        return [
            ...$answer,
            'rulesNote' => $this->rulesNotePrompt(),
            'rules' => $this->digest->rulesOf($found->system, $found->version),
        ];
    }

    /**
     * Why it is this one.
     */
    private function becausePrompt(SystemInForce $found): string
    {
        if ($found->isNextInRow) {
            return __('artifacts.prompts.system.next_in_row');
        }

        return __("artifacts.prompts.system.{$found->source->value}");
    }

    /**
     * @return string
     */
    private function fromOutsidePrompt(): string
    {
        return __('artifacts.prompts.system.from_outside');
    }

    /**
     * @return string
     */
    private function noRulesPrompt(): string
    {
        return __('artifacts.prompts.system.no_rules');
    }

    /**
     * @return string
     */
    private function rulesNotePrompt(): string
    {
        return __('artifacts.prompts.system.rules');
    }
}
