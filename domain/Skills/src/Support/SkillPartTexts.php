<?php

declare(strict_types=1);

namespace Domain\Skills\Support;

use App\Engine\Domains\ShippedText;
use App\Engine\Texts\MarkdownLineJoiner;
use App\Http\Pages\Contracts\ShippedPartTexts;
use Domain\Skills\Http\SkillRequirement;
use Domain\Skills\Models\Skill;
use Illuminate\Support\Str;
use Override;

/**
 * The parts of a shipped skill as a user reads them.
 */
final readonly class SkillPartTexts implements ShippedPartTexts
{
    /**
     * What stands between the facts of a skill and its body.
     */
    private const string BODY_GAP = "\n---\n\n";

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function shownAs(string $part, string $value): string
    {
        if ($part !== Skill::REQUIRED_PART) {
            return $this->textOf($value);
        }

        return SkillRequirement::of($value === ShippedText::of(true))->stateLabel();
    }

    /**
     * The facts of the skill as they are, and its body with each paragraph on one line.
     */
    private function textOf(string $value): string
    {
        $facts = Str::before($value, self::BODY_GAP);
        $body = MarkdownLineJoiner::join(Str::after($value, self::BODY_GAP));

        return $facts.self::BODY_GAP.$body;
    }
}
