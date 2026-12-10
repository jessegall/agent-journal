<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Bus\ConsoleOwner;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Skills\Contracts\SkillCatalogue;
use App\Deprecated\Skills\Data\SkillAgentSelection;
use App\Deprecated\Skills\Dtos\SkillKey;
use App\Deprecated\Skills\Exceptions\SkillConditionInvalid;
use App\Deprecated\Skills\Exceptions\SkillConflict;
use App\Deprecated\Skills\Exceptions\SkillDeclarationInvalid;
use App\Deprecated\Skills\Exceptions\SkillKeyInvalid;
use App\Deprecated\Skills\Exceptions\SkillMissing;
use App\Deprecated\Skills\Exceptions\SkillRecipientUnavailable;
use App\Deprecated\Skills\Exceptions\SkillSourceInvalid;
use App\Deprecated\Skills\SkillPreview;
use Illuminate\Console\Command;

/**
 * Explains who a skill reaches, as the journal's owner: every agent with its match, no match or unavailable answer and
 * the safe reason, or one agent's whole selection. It writes nothing.
 *
 * @deprecated
 */
final class SkillPreviewCommand extends Command
{
    protected $signature = 'skill:preview {key : The key of the skill} {--agent= : One agent whose selection to show} {--json : Print the preview as JSON}';

    protected $description = 'Show which agents a skill reaches and why';

    public function handle(SkillCatalogue $skills, ConsoleOwner $owner, SkillPreview $preview): int
    {
        return $owner->within(fn () => $this->printPreview($skills, $preview));
    }

    private function printPreview(SkillCatalogue $skills, SkillPreview $preview): int
    {
        try {
            $resolver = $skills;
            $skill = $resolver->find(SkillKey::fromString((string) $this->argument('key')));

            if ($this->option('agent') !== null) {
                $agent = AgentResolver::one((string) $this->option('agent'))->resolve();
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
