<?php

declare(strict_types=1);

namespace Domain\Skills\Support;

use App\Engine\Domains\ShippedText;
use App\Http\Pages\Contracts\ShippedPartTexts;
use Domain\Skills\Http\SkillRequirement;
use Domain\Skills\Models\Skill;
use Override;

/**
 * The parts of a shipped skill as a user reads them.
 */
final readonly class SkillPartTexts implements ShippedPartTexts
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function shownAs(string $part, string $value): string
    {
        if ($part !== Skill::REQUIRED_PART) {
            return $value;
        }

        return SkillRequirement::of($value === ShippedText::of(true))->stateLabel();
    }
}
