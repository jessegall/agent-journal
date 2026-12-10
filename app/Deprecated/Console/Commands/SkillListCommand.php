<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Skills\Contracts\SkillCatalogue;
use App\Deprecated\Skills\Dtos\SkillEntry;
use App\Deprecated\Skills\Exceptions\SkillConflict;
use App\Deprecated\Skills\Exceptions\SkillDeclarationInvalid;
use App\Deprecated\Skills\Exceptions\SkillSourceInvalid;
use Illuminate\Console\Command;

/**
 * Lists the skill catalogue: each skill's key, name, owner, origin, current revision of a stored skill and digest, or
 * why the catalogue cannot be built.
 *
 * @deprecated
 */
final class SkillListCommand extends Command
{
    protected $signature = 'skill:list {--json : Print the list as JSON}';

    protected $description = 'List the skills of the catalogue';

    public function handle(SkillCatalogue $resolver): int
    {
        try {
            $skills = $resolver->all();
        } catch (SkillSourceInvalid|SkillConflict|SkillDeclarationInvalid $failure) {
            $this->error($failure->getMessage());

            return self::FAILURE;
        }

        return $this->showSkills($skills);
    }

    /** @param list<SkillEntry> $skills */
    private function showSkills(array $skills): int
    {
        $records = array_map(
            fn (SkillEntry $skill) => [
                'key' => $skill->key->key,
                'name' => $skill->name,
                'owner' => $skill->owner,
                'source' => $skill->origin->value,
                'revision' => $skill->revision,
                'digest' => $skill->rendered->digest,
            ],
            $skills,
        );

        if ($this->option('json')) {
            $this->line(json_encode($records, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        $this->table(['Key', 'Name', 'Owner', 'Source', 'Revision', 'Digest'], array_map(array_values(...), $records));

        return self::SUCCESS;
    }
}
