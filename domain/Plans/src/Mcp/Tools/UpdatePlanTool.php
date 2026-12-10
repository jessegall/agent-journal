<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Plans\Commands\UpdatePlan\UpdatePlanCommand;
use Domain\Plans\Data\UpdatePlanData;
use Domain\Plans\Enums\PlanStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Changes a plan\'s title, brief or status; what is left out stays.')]
final class UpdatePlanTool extends CommandTool
{
    protected string $name = 'plans_update';

    /**
     * The input the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'plan' => $schema->string()->description('The id of the plan.')->required(),
            'title' => $schema->string()->description('The new title.'),
            'brief' => $schema->string()->description('The new brief.'),
            'status' => $schema->string()->enum(PlanStatus::class)->description('The new status.'),
        ];
    }

    /**
     * The command the request asks for: updates the plan.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $changes = $request->only(['title', 'brief', 'status']);
        $data = UpdatePlanData::validateAndCreate($changes);

        return new UpdatePlanCommand($actor->getKey(), $request->string('plan')->toString(), $data);
    }
}
