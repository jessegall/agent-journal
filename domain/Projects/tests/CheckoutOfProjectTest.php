<?php

declare(strict_types=1);

namespace Domain\Projects\Tests;

use Domain\Projects\Contracts\ProjectsApi;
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

        $this->assertTrue($projects->isCheckoutOf($projectId, $checkout->id));
        $this->assertFalse($projects->isCheckoutOf('01JOTHERPROJECTAAAAAAAAAAA', $checkout->id));
        $this->assertFalse($projects->isCheckoutOf($projectId, '01JOTHERCHECKOUTAAAAAAAAAA'));
    }

    public function test_the_files_of_a_projects_own_checkout_are_found_and_those_of_another_are_not(): void
    {
        [, $checkout] = $this->hostWithCheckout();

        $projects = $this->app->make(ProjectsApi::class);
        $projectId = $checkout->project_id;

        $this->assertTrue($projects->checkoutSourceOf($projectId, $checkout->id)->isDefined());
        $this->assertFalse($projects->checkoutSourceOf('01JOTHERPROJECTAAAAAAAAAAA', $checkout->id)->isDefined());
        $this->assertFalse($projects->checkoutSourceOf($projectId, '01JOTHERCHECKOUTAAAAAAAAAA')->isDefined());
    }
}
