<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Mcp\Attributes\UseWords;
use App\Mcp\Attributes\WholeOutput;
use App\Mcp\JournalTool;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\PlanOverviewReader;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * One plan whole: its brief, all that was written about it, and its phases with where each task stands.
 */
#[WholeOutput]
#[Name('plan_overview')]
#[Policy(Plan::class, Authorize::Read)]
#[UseWords('plans.mcp.tools.overview.done')]
#[Description('plans.mcp.tools.overview.description')]
final class PlanOverviewTool extends JournalTool
{
    /**
     * Gives the plan by its id.
     */
    public function handle(Request $request, RecordTypeRegistry $records, PlanOverviewReader $overviews): Response
    {
        $planId = $records->idOf(Plan::class, $request->string('plan')->toString());

        return Response::json($overviews->overviewOf($planId));
    }

    /**
     * The plan to read.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return ['plan' => $schema->string()->description(__('plans.mcp.tools.overview.plan.description'))->required()];
    }
}
