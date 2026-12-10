<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Concerns;

use App\Deprecated\Skills\Data\SkillAvailability;
use App\Deprecated\Skills\Data\SkillRecipient;
use App\Deprecated\Skills\Dtos\ConditionResult;
use App\Deprecated\Skills\Dtos\ExcludedSkill;
use App\Deprecated\Skills\Dtos\SkillEntry;
use App\Deprecated\Skills\Dtos\SkillSelection;

/**
 * Selects the skills of one context, for the handler that hands them and the preview that shows them: only skills whose condition matches, that are switched on and that the start
 * profile has. A profile never makes a skill eligible that its condition does not match; a mandatory skill that is not
 * selected is left out, never refused.
 *
 * @deprecated
 */
trait SelectsSkills
{
    /**
     * @param  list<SkillEntry>  $skills
     */
    private function selectedSkills(array $skills, SkillRecipient $recipient): SkillSelection
    {
        $availability = $recipient->profile->availability;

        return $this->selectForAvailability($skills, $recipient, $availability);
    }

    /**
     * @param  list<SkillEntry>  $selected
     */
    private function digestOf(array $selected, SkillRecipient $recipient): string
    {
        $encodedSelection = (string) json_encode([
            'session' => $recipient->sessionId,
            'environment' => $recipient->environment,
            'profile' => $recipient->profile->revisionText(),
            'driver' => $recipient->driver?->key,
            'provider' => $recipient->provider?->key,
            'skills' => array_map(fn (SkillEntry $skill) => [
                $skill->key->key,
                $skill->rendered->digest,
                $skill->condition->toArray(),
            ], $selected),
        ], JSON_THROW_ON_ERROR);

        return hash('sha256', $encodedSelection);
    }

    private function reason(
        ConditionResult $evaluation,
        SkillAvailability $availability,
        SkillEntry $skill,
    ): string|null {
        if (! $evaluation->isMatch()) {
            return $evaluation->outcome->value.':'.$evaluation->reason;
        }

        return $availability->exclusionOf($skill->key);
    }

    /**
     * @param  list<SkillEntry>  $skills
     */
    private function selectForAvailability(
        array $skills,
        SkillRecipient $recipient,
        SkillAvailability $availability,
    ): SkillSelection {
        $selected = [];
        $excluded = [];

        foreach ($skills as $skill) {
            $evaluation = $skill->condition->evaluate($recipient);

            $reason = $this->reason($evaluation, $availability, $skill);

            if ($reason === null) {
                $selected[] = $skill;
            } else {
                $excluded[$skill->key->key] = new ExcludedSkill($skill->key, $reason);
            }
        }

        return new SkillSelection($selected, array_values($excluded), $this->digestOf($selected, $recipient));
    }
}
