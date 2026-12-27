<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Mcp\JournalServer;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\CommentsDomain;
use Domain\Comments\Data\CreateCommentData;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\Mcp\Tools\PlanOverviewTool;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(CommentsDomain::class)]
#[TestSubject(PlanOverviewTool::class)]
final class CommentsInPlanOverviewTest extends EngineTestCase
{
    public function test_a_plan_comes_with_its_comments(): void
    {
        $this->actor();

        $plan = $this->dispatch(new CreatePlanCommand(CreatePlanData::new(title: 'Ship it')));

        $this->dispatch(new CreateCommentCommand(CreateCommentData::new('Do this one first.', "plan:{$plan->id}")));

        JournalServer::tool(PlanOverviewTool::class, ['plan' => $plan->id])
            ->assertHasNoErrors()
            ->assertSee('Do this one first.');
    }
}
