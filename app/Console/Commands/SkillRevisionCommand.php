<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Concerns\NamesStoredSkill;
use App\Console\Concerns\PrintsSkillRefusals;
use App\Resolvers\Skills\SkillRevisionResolver;
use App\Skills\Data\SkillSection;
use App\Skills\SkillAuthoringService;
use Illuminate\Console\Command;

/**
 * Shows one revision of a stored skill as it was saved: its name, description, condition and sections.
 */
final class SkillRevisionCommand extends Command
{
    use NamesStoredSkill;
    use PrintsSkillRefusals;

    protected $signature = 'skill:revision {number : The skill number or key} {revision : The revision number}';

    protected $description = 'Show one revision of a stored skill';

    public function handle(SkillAuthoringService $console): int
    {
        return $this->printRefusals($console, fn () => $this->printRevision($console));
    }

    /**
     * @return non-empty-list<non-falsy-string>
     */
    private function printRevision(SkillAuthoringService $console): array
    {
        $skill = $console->storedSkill($this->skillNumber());

        $revision = SkillRevisionResolver::numbered(
            $skill,
            (int) $this->argument('revision'),
        )->resolve();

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
