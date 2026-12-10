<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Skills\Contracts\SkillCatalogue;
use App\Skills\Dtos\SkillEntry;
use App\Skills\Dtos\SkillKey;
use App\Skills\Exceptions\SkillConflict;
use App\Skills\Exceptions\SkillDeclarationInvalid;
use App\Skills\Exceptions\SkillKeyInvalid;
use App\Skills\Exceptions\SkillMissing;
use App\Skills\Exceptions\SkillSourceInvalid;
use Illuminate\Console\Command;

/**
 * Prints one skill's rendered SKILL.md exactly as a driver reads it.
 *
 * @deprecated
 */
final class SkillShowCommand extends Command
{
    protected $signature = 'skill:show {key : The key of the skill} {--json : Print the skill and its digest as JSON}';

    protected $description = 'Show the rendered text of a skill';

    public function handle(SkillCatalogue $skills): int
    {
        try {
            $skill = $skills->find(SkillKey::fromString((string) $this->argument('key')));
        } catch (SkillKeyInvalid|SkillMissing|SkillSourceInvalid|SkillConflict|SkillDeclarationInvalid $failure) {
            $this->error($failure->getMessage());

            return self::FAILURE;
        }

        return $this->showSkill($skill);
    }

    private function showSkill(SkillEntry $skill): int
    {
        if ($this->option('json')) {
            $json = json_encode(
                [
                    'key' => $skill->key->key,
                    'owner' => $skill->owner,
                    'source' => $skill->origin->value,
                    'digest' => $skill->rendered->digest,
                    'markdown' => $skill->rendered->markdown,
                ],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES,
            );

            $this->line($json);

            return self::SUCCESS;
        }

        $this->output->write($skill->rendered->markdown);

        return self::SUCCESS;
    }
}
