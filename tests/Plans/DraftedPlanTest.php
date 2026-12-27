<?php

declare(strict_types=1);

namespace Tests\Plans;

use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Plans\Http\Pages\PlansIndexPage;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(PlansIndexPage::class)]
final class DraftedPlanTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_a_plan_can_also_be_drafted_by_an_agent(): void
    {
        $this->actor();

        $this->codexAccount('Work');

        $this->get('/plans')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('landing.ways.1.title', __('autofill.way.label'))
            ->where('landing.ways.1.line', __('autofill.way.line'))
            ->where('landing.ways.1.action.isDrafted', true));
    }
}
