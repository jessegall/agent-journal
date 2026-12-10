<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Bus\ConsoleOwner;
use App\Console\Concerns\AuthorsSkills;
use App\Console\Concerns\NamesStoredSkill;
use App\Console\Concerns\PrintsSkillRefusals;
use App\Skills\Contracts\SkillCatalogue;
use App\Skills\Data\SkillSection;
use Illuminate\Console\Command;

/**
 * Shows one revision of a stored skill as it was saved: its name, description, condition and sections.
 *
 * @deprecated
 */
final class SkillRevisionCommand extends Command
{
    use AuthorsSkills;
    use NamesStoredSkill;
    use PrintsSkillRefusals;

    protected $signature = 'skill:revision {number : The skill number or key} {revision : The revision number}';

    protected $description = 'Show one revision of a stored skill';

    public function handle(ConsoleOwner $owner, SkillCatalogue $skills): int
    {
        return $this->printRefusals($owner, fn () => $this->printRevision($skills));
    }

    /**
     * @return non-empty-list<non-falsy-string>
     */
    private function printRevision(SkillCatalogue $skills): array
    {
        $skill = $this->storedSkill($this->skillNumber(), $skills);

        $revision = $skill->revisions()->atRevision((int) $this->argument('revision'))->firstOrFail();

        return [
            "Revision {$revision->revision}: {$revision->name}",
            "Description: {$revision->description}",
            'Condition: '.json_encode($revision->condition, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
            ...array_map(
                fn (SkillSection $section) => <<<TEXT
                ## {$section->heading}

                {$section->storedText()}
                TEXT,
                $revision->sections->items(),
            ),
        ];
    }
}
