<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Options\Option;
use Domain\Artifacts\Data\SystemAnswerData;
use Domain\Artifacts\Dto\SystemInForce;
use Domain\Artifacts\Models\Artifact;
use Spatie\LaravelData\Optional;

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
     * @return Option<SystemAnswerData>
     */
    public function ofTie(Artifact $artifact): Option
    {
        $project = Option::fromValue($artifact->project_key->getOrElse(null));

        return Option::fromValue($artifact->getAttribute('system_artifact_id'))
            ->flatMap(fn (string $tied): Option => $this->systems->namedFor($tied, $project))
            ->map($this->of(...));
    }

    /**
     * What an agent is told of the system that counts.
     */
    public function of(SystemInForce $found): SystemAnswerData
    {
        if (! $found->isApproved) {
            return $this->withoutFiles($found, $this->notApprovedPrompt());
        }

        $digest = $this->digest->of($found->system, $found->version);
        $rules = $this->digest->rulesOf($found->system, $found->version);

        $rulesNote = $rules->isDefined() ? $this->rulesNotePrompt() : Optional::create();

        return new SystemAnswerData(
            id: $found->system->id,
            title: $found->system->title,
            version: $found->version,
            countsBecause: $this->becausePrompt($found),
            from: $this->fromOutsidePrompt(),
            values: $digest->values,
            valuesNotGiven: $digest->valuesNotGiven,
            components: $digest->components,
            rulesNote: $rulesNote,
            rules: $rules->getOrCall($this->rulesNotTakenPrompt(...)),
        );
    }

    /**
     * The answer that says nothing the files of the system say.
     */
    private function withoutFiles(SystemInForce $found, string $rules): SystemAnswerData
    {
        return new SystemAnswerData(
            id: $found->system->id,
            title: $found->system->title,
            version: $found->version,
            countsBecause: $this->becausePrompt($found),
            from: Optional::create(),
            values: Optional::create(),
            valuesNotGiven: Optional::create(),
            components: Optional::create(),
            rulesNote: Optional::create(),
            rules: $rules,
        );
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
