<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Agents\Models\Agent;
use App\Resolvers\Agents\AgentResolver;
use App\Skills\Contracts\SkillRepository;
use App\Skills\Data\SkillAgentSelection;
use App\Skills\Dtos\SkillKey;
use App\Skills\Exceptions\SkillAgentHidden;
use App\Skills\Exceptions\SkillConditionInvalid;
use App\Skills\Exceptions\SkillConflict;
use App\Skills\Exceptions\SkillDeclarationInvalid;
use App\Skills\Exceptions\SkillKeyInvalid;
use App\Skills\Exceptions\SkillMissing;
use App\Skills\Exceptions\SkillRecipientUnavailable;
use App\Skills\Exceptions\SkillSourceInvalid;
use App\Skills\SkillAuthoringService;
use App\Skills\SkillPreview;
use Illuminate\Console\Command;

/**
 * Explains who a skill reaches, as the journal's owner: every agent with its match, no match or unavailable answer and
 * the safe reason, or one agent's whole selection. It writes nothing.
 */
final class SkillPreviewCommand extends Command
{
    protected $signature = 'skill:preview {key : The key of the skill} {--agent= : One agent whose selection to show} {--json : Print the preview as JSON}';

    protected $description = 'Show which agents a skill reaches and why';

    public function handle(SkillRepository $skills, SkillAuthoringService $authoring, SkillPreview $preview): int
    {
        return $authoring->within(fn () => $this->printPreview($skills, $preview));
    }

    private function printPreview(SkillRepository $skills, SkillPreview $preview): int
    {
        try {
            $resolver = $skills;
            $skill = $resolver->find(SkillKey::fromString((string) $this->argument('key')));

            if ($this->option('agent') !== null) {
                $agent = AgentResolver::oneById((string) $this->option('agent'))->resolve();
                $reply = $preview->forAgent($skill, $resolver->all(), $agent);

                return $this->printReply($reply);
            }

            $audience = $preview->audience($skill);
        } catch (
            SkillKeyInvalid
            |SkillMissing
            |SkillSourceInvalid
            |SkillConflict
            |SkillDeclarationInvalid
            |SkillConditionInvalid
            |SkillAgentHidden
            |SkillRecipientUnavailable $failure
        ) {
            $this->error($failure->getMessage());

            return self::FAILURE;
        }

        if ($this->option('json')) {
            $this->line(json_encode($audience, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        $this->line("Skill {$audience['key']} reaches {$audience['audience']}.");

        $this->table(['Agent', 'Name', 'Outcome', 'Reason'], array_map(array_values(...), $audience['agents']));

        return self::SUCCESS;
    }

    private function printReply(SkillAgentSelection $reply): int
    {
        if ($this->option('json')) {
            $this->line(json_encode($reply->toArray(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        $this->line($reply->summary());

        return self::SUCCESS;
    }
}
