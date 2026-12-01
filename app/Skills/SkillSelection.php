<?php

declare(strict_types=1);

namespace App\Skills;

use App\Skills\Values\ExcludedSkill;
use App\Skills\Values\SelectedSkills;
use App\Skills\Values\SkillContext;
use App\Skills\Values\SkillEntry;

/**
 * Selects the skills of one context: only skills whose condition matches, that are switched on and that the start
 * profile has. A profile never makes a skill eligible that its condition does not match; a mandatory skill that is not
 * selected is left out, never refused.
 */
final readonly class SkillSelection
{
    /**
     * @param  list<SkillEntry>  $skills
     */
    public function select(array $skills, SkillContext $context): SelectedSkills
    {
        $availability = $context->profile->availability;
        $selected = [];
        $excluded = [];

        foreach ($skills as $skill) {
            $evaluation = $skill->condition->evaluate($context);

            $reason = $evaluation->isMatch()
                ? $availability->exclusionOf($skill->key)
                : $evaluation->outcome->value.':'.$evaluation->reason;

            if ($reason === null) {
                $selected[] = $skill;
            } else {
                $excluded[$skill->key->key] = new ExcludedSkill($skill->key, $reason);
            }
        }

        return new SelectedSkills($selected, array_values($excluded), $this->digestOf($selected, $context));
    }

    /**
     * @param  list<SkillEntry>  $selected
     */
    private function digestOf(array $selected, SkillContext $context): string
    {
        return hash('sha256', (string) json_encode([
            'session' => $context->sessionId,
            'environment' => $context->environment,
            'profile' => $context->profile->revisionText(),
            'driver' => $context->driver?->key,
            'provider' => $context->provider?->key,
            'skills' => array_map(fn (SkillEntry $skill) => [
                $skill->key->key,
                $skill->rendered->digest,
                $skill->condition->toArray(),
            ], $selected),
        ], JSON_THROW_ON_ERROR));
    }
}
