<?php

declare(strict_types=1);

namespace Domain\BoxOrg\Tests;

use Domain\BoxOrg\BoxOrgDomain;

final class BoxOrgTest
{
    public function test_the_title(): void
    {
        $this->assertSame('Box Org', new BoxOrgDomain()->title());
        $this->assertDatabaseCount('box_org_teams', 0);
    }
}
