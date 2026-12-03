<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Agents\Commands\StartSubagent\StartSubagentCommand;
use App\Agents\Resources\StartedSubagentData;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\Command;
use App\Mcp\Attributes\VisibleToProfiles;
use App\Mcp\Data\ToolResult;
use App\Mcp\Enums\DiscoveryProfile;
use App\Mcp\Support\ToolArguments;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[IsDestructive(false)]
#[Name('agents_start')]
#[Dispatches(StartSubagentCommand::class)]
#[VisibleToProfiles(DiscoveryProfile::Agent)]
#[Description('Delegate a bounded job to a fresh child agent of a profile you may delegate to (agents_profiles lists their keys), under your owner\'s open assignment; the brief is its first message. Keep request_key when retrying.')]
final class StartSubagentTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'profile_key' => $schema->string()->max(100)->required(),
            'name' => $schema->string()->max(StartSubagentCommand::NAME_CHARACTER_LIMIT)->required(),
            'brief' => $schema->string()->required(),
            'model' => $schema->string()->max(100),
            'effort' => $schema->string()->max(50),
            'reuse_child_id' => $schema->string(),
        ];
    }

    protected function command(ToolArguments $arguments): Command
    {
        $profileKey = $arguments->text('profile_key');
        $name = $arguments->text('name');
        $brief = $arguments->text('brief');
        $model = $arguments->optionalText('model');
        $effort = $arguments->optionalText('effort');
        $reuseChildId = $arguments->optionalText('reuse_child_id');

        return new StartSubagentCommand(
            $profileKey,
            $name,
            $brief,
            $model,
            $effort,
            $reuseChildId,
        );
    }

    /**
     * @param  StartedSubagentData  $started
     */
    protected function present(mixed $started): ToolResult
    {
        return ToolResult::succeeded($started, []);
    }
}
