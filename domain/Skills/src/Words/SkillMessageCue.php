<?php

declare(strict_types=1);

namespace Domain\Skills\Words;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Contracts\KnownFrameReader;
use App\Engine\Triggers\Contracts\MessageCue;
use Domain\Skills\Dto\SkillWordMatch;
use Domain\Skills\States\SkillsRootState;
use Override;

/**
 * Gives an agent beside its messages a line about which skills their words ask it to read.
 */
final readonly class SkillMessageCue implements MessageCue
{
    public function __construct(private WordSkillReader $skills, private KnownFrameReader $frames) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function lineFor(string $actorId, array $shown): Option
    {
        $matches = $this->skills->matchesFor($actorId, $shown);

        if ($matches === []) {
            return new None();
        }

        foreach ($this->frames->heldBy(SkillsRootState::class, [$actorId]) as $root) {
            $matches = array_diff_key($matches, array_flip($root->readIds));
        }

        if ($matches === []) {
            return new None();
        }

        $named = static fn (SkillWordMatch $match): string => "{$match->name} ({$match->skillId})";
        $skills = implode(', ', array_map($named, array_values($matches)));
        $words = [];

        foreach ($matches as $match) {
            foreach ($match->word as $word) {
                $words[] = "\"{$word}\"";
            }
        }

        return new Some(self::askingPrompt($skills, $words));
    }

    /**
     * The line that asks to read the skills, naming the words that ask for them when there are any.
     *
     * @param  string  $skills
     * @param  list<string>  $words
     * @return string
     */
    private static function askingPrompt(string $skills, array $words): string
    {
        if ($words === []) {
            return __('skills.prompts.read_for_message', ['skills' => $skills]);
        }

        return __('skills.prompts.read_for_words', [
            'skills' => $skills,
            'words' => implode(', ', array_unique($words)),
        ]);
    }
}
