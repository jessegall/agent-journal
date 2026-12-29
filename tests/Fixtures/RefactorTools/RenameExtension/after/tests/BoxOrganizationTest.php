<?php

declare(strict_types=1);

namespace Domain\BoxOrganization\Tests;

use Domain\BoxOrganization\BoxOrganizationDomain;

final class BoxOrganizationTest
{
    public function test_the_title(): void
    {
        $this->assertSame('Box Org', new BoxOrganizationDomain()->title());
        $this->assertDatabaseCount('box_organization_teams', 0);
    }
}
