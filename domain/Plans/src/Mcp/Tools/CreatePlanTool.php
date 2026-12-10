<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Concerns\CreatesInSelectedProject;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use App\Projects\Contracts\ProjectDestination;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Enums\PlanTextLimit;
use Domain\Plans\Enums\PlanType;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use PhpOption\Option;

/**
 * @deprecated
 */
#[IsIdempotent]
#[IsDestructive(false)]
#[Name('plans_create')]
#[DispatchesCommand(CreatePlanCommand::class)]
#[Description('Create a plan with a title, brief, and type.')]
final class CreatePlanTool extends PlanWriteTool
{
    use CreatesInSelectedProject;

    public function __construct(private readonly ProjectDestination $destination) {}

    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->max(PlanTextLimit::Title->value)->required(),
            'brief' => $schema->string()->max(PlanTextLimit::Brief->value)->required(),
            'type' => $this->typeSchema($schema)->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): CreatePlanCommand
    {
        $title = $arguments->text('title');
        $brief = $arguments->text('brief');
        $type = $arguments->enum('type', PlanType::class);

        return new CreatePlanCommand(
            title: $title,
            brief: $brief,
            type: $type,
            projectId: $this->selectedProject(),
        );
    }

    /**
     * @param  Option<mixed>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        $planId = $replied->get();

        return ToolResult::succeeded(['plan_id' => $planId]);
    }

    /**
     * The calling agent's project, which the plan belongs to.
     */
}
