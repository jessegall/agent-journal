<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Options\Option;
use Domain\Artifacts\Dto\SystemInForce;
use Domain\Artifacts\Models\Artifact;

/**
 * The design system an agent draws with: nothing its files say until a person said yes to it, and after that its values,
 * component names and rules, marked as from outside.
 */
final readonly class SystemAnswer
{
    public function __construct(private SystemDigest $digest, private DesignSystemsInForce $systems) {}

    /**
     * What an agent is told of the design system the artifact is drawn with; none when it has none or nobody chose it
     * any more.
     *
     * @param  Artifact  $artifact
     * @return Option<array<string, mixed>>
     */
    public function ofTie(Artifact $artifact): Option
    {
        $project = Option::fromValue($artifact->project_key->getOrElse(null));

        return Option::fromValue($artifact->getAttribute('system_artifact_id'))
            ->flatMap(fn (string $tied): Option => $this->systems->namedFor($tied, $project))
            ->map($this->of(...));
    }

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
     * The words that the system comes from outside.
     */
    private function fromOutsidePrompt(): string
    {
        return __('artifacts.prompts.system.from_outside');
    }

    /**
     * The words that the system is not approved.
     */
    private function notApprovedPrompt(): string
    {
        return __('artifacts.prompts.system.not_approved');
    }

    /**
     * The words that the rules were not taken.
     */
    private function rulesNotTakenPrompt(): string
    {
        return __('artifacts.prompts.system.rules_not_taken');
    }

    /**
     * The words that go with the rules.
     */
    private function rulesNotePrompt(): string
    {
        return __('artifacts.prompts.system.rules');
    }
}
