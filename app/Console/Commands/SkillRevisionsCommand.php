<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\Concerns\NamesStoredSkill;
use App\Console\Concerns\PrintsSkillRefusals;
use App\Resolvers\Skills\SkillRevisionResolver;
use App\Skills\Models\SkillRevision;
use App\Skills\SkillAuthoringService;
use Illuminate\Console\Command;

/**
 * Lists a stored skill's revisions, newest first, with its status.
 */
final class SkillRevisionsCommand extends Command
{
    use NamesStoredSkill;
    use PrintsSkillRefusals;

    private const int RECORDS = 100;

    protected $signature = 'skill:revisions {number : The skill number or key}';

    protected $description = 'List the revisions of a stored skill';

    public function handle(SkillAuthoringService $console): int
    {
        return $this->printRefusals($console, fn () => $this->printRevisions($console));
    }

    /**
     * @return list<string>
     */
    private function printRevisions(SkillAuthoringService $console): array
    {
        $skill = $console->storedSkill($this->skillNumber());

        $findHistory = array_values(SkillRevisionResolver::historyFor($skill, self::RECORDS)->many()->resolve()->all());

        $records = array_map(
            fn (SkillRevision $revision) => [
                $revision->revision,
                $revision->name,
                "{$revision->author_type}:{$revision->author_id}",
                (string) $revision->source_key,
                $revision->created_at->toIso8601String(),
            ],
            $findHistory,
        );

        $this->table(
            ['Revision', 'Name', 'Author', 'Copied from', 'Saved'],
            $records,
        );

        return $console->statusLines($skill);
    }
}
