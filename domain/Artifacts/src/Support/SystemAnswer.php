<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use Domain\Artifacts\Dto\SystemInForce;

/**
 * The design system an agent draws with: nothing its files say until a person said yes to it, and after that its values,
 * component names and rules, marked as from outside.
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
        ];

        if (! $found->isApproved) {
            return [
                ...$answer,
                'rules' => $this->notApprovedPrompt(),
            ];
        }

        $answer = [
            ...$answer,
            'from' => $this->fromOutsidePrompt(),
            ...$this->digest->of($found->system, $found->version),
        ];

        foreach ($this->digest->rulesOf($found->system, $found->version) as $rules) {
            return [
                ...$answer,
                'rulesNote' => $this->rulesNotePrompt(),
                'rules' => $rules,
            ];
        }

        return [
            ...$answer,
            'rules' => $this->rulesNotTakenPrompt(),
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
    private function notApprovedPrompt(): string
    {
        return __('artifacts.prompts.system.not_approved');
    }

    /**
     * @return string
     */
    private function rulesNotTakenPrompt(): string
    {
        return __('artifacts.prompts.system.rules_not_taken');
    }

    /**
     * @return string
     */
    private function rulesNotePrompt(): string
    {
        return __('artifacts.prompts.system.rules');
    }
}
