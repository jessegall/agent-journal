<?php

declare(strict_types=1);

namespace Domain\Skills;

use App\Engine\Records\RecordReference;
use App\Engine\Search\Contracts\SearchProvider;
use App\Engine\Search\SearchHit;
use Domain\Skills\Models\Skill;
use PhpOption\None;

/**
 * Finds the skill records whose name holds the words.
 */
final readonly class SkillSearch implements SearchProvider
{
    public function search(string $words, int $limit): array
    {
        $skillRecords = Skill::query()->containingWords($words)->limit($limit)->get();

        return array_values($skillRecords->map(self::hitOf(...))->all());
    }

    /**
     * Makes the search hit for a skill.
     */
    private static function hitOf(Skill $skill): SearchHit
    {
        $address = route('skills.show', $skill->id);
        $record = RecordReference::of($skill);

        return new SearchHit(
            $record,
            "#{$skill->number} {$skill->name}",
            None::create(),
            $address,
        );
    }
}
