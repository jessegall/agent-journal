<?php

declare(strict_types=1);

namespace Domain\Projects\Tests;

use Domain\Projects\CheckoutSources;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\ProjectFilters;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(\Domain\Projects\ProjectsApi::class)]
final class CheckoutOfProjectTest extends EngineTestCase
{
    use SeedsNativeHosts;

    public function test_a_checkout_is_known_as_its_own_projects_and_no_other(): void
    {
        [, $checkout] = $this->hostWithCheckout();

        $projects = $this->app->make(ProjectsApi::class);
        $projectId = $checkout->project_id;

        $this->assertCount(1, $projects->findMany(ProjectFilters::holdingCheckout($checkout->id)->only($projectId)));

        $this->assertEmpty(
            $projects->findMany(ProjectFilters::holdingCheckout($checkout->id)->only('01JOTHERPROJECTAAAAAAAAAAA')),
        );

        $this->assertEmpty(
            $projects->findMany(ProjectFilters::holdingCheckout('01JOTHERCHECKOUTAAAAAAAAAA')->only($projectId)),
        );
    }

    public function test_the_files_of_a_projects_own_checkout_are_found_and_those_of_another_are_not(): void
    {
        [, $checkout] = $this->hostWithCheckout();

        $projects = $this->app->make(ProjectsApi::class);
        $projectId = $checkout->project_id;

        $sources = $this->app->make(CheckoutSources::class);
        $holding = ProjectFilters::holdingCheckout($checkout->id);

        $this->assertSame([$projectId], $projects->findMany($holding->only($projectId), $sources)->keys()->all());
        $this->assertEmpty($projects->findMany($holding->only('01JOTHERPROJECTAAAAAAAAAAA'), $sources));
    }
}
