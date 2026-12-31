<?php

declare(strict_types=1);

namespace Domain\Skills\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use App\Mcp\TriggerRowsSchema;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Models\Skill;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('skills_update')]
#[Policy(Skill::class, Authorize::Update)]
#[Description('skills.mcp.tools.update.description.changes_a_skill')]
final class UpdateSkillTool extends CommandTool
{
    protected string $command = UpdateSkillCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'skill' => $schema->string()->description(__('skills.mcp.tools.update.skill.description'))->required(),
            'name' => $schema->string()->description(__('skills.mcp.tools.update.name.description')),
            'description' => $schema->string()->description(__('skills.mcp.tools.update.description.when_to_read')),
            'body' => $schema->string()->description(__('skills.mcp.tools.update.body.description')),
            'triggers' => app(TriggerRowsSchema::class)->of($schema)
                ->description(__('skills.mcp.tools.update.triggers.description')),
        ];
    }
}
