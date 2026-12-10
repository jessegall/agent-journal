<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Bus\ConsoleOwner;
use App\Bus\Contracts\CommandBus;
use App\Console\Concerns\AuthorsSkills;
use App\Console\Concerns\NamesStoredSkill;
use App\Console\Concerns\PrintsSkillRefusals;
use App\Resolvers\Skills\SkillResolver;
use App\Skills\Commands\RetireSkill\RetireSkillCommand;
use App\Skills\Contracts\SkillCatalogue;
use App\Skills\Models\Skill;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Retires a stored skill you own; its revisions stay readable.
 *
 * @deprecated
 */
final class SkillRetireCommand extends Command
{
    use AuthorsSkills;
    use NamesStoredSkill;
    use PrintsSkillRefusals;

    protected $signature = 'skill:retire {number : The skill number or key} {--expected-revision= : The revision you read} {--request-id= : Send again under the id a failed attempt printed}';

    protected $description = 'Retire a stored skill';

    public function handle(ConsoleOwner $owner, SkillCatalogue $skills, CommandBus $commands): int
    {
        $requestId = (string) ($this->option('request-id') ?? Str::ulid());
        $this->line("Request id: {$requestId}");

        return $this->printRefusals($owner, fn (): mixed => $this->retireSkill($skills, $commands, $requestId));
    }

    private function retireSkill(SkillCatalogue $skills, CommandBus $commands, string $requestId): mixed
    {
        $skill = $this->storedSkill($this->skillNumber(), $skills);

        $retiredSkill = $commands->run(new RetireSkillCommand(
            skill: $skill->id,
            expectedRevision: (int) $this->option('expected-revision'),
            requestId: $requestId,
        ))->get();

        $retired = SkillResolver::one($skill->id)->resolve();

        return [
            "Skill {$retiredSkill->number} ({$skill->key}) is retired.",
            ...$retired->statusLines(),
        ];
    }
}
