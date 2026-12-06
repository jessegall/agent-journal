<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\CoreClassUsage;
use Tests\Architecture\Support\ProjectRootList;
use Tests\Support\TimeLimits\TimeLimit;

final class CoreCodeOfOneDomainTest extends TestCase
{
    #[TimeLimit(seconds: 90, reason: 'A cold checkout parses declarations and references across core and the domains.')]
    public function test_core_classes_used_by_one_domain_live_in_that_domain(): void
    {
        $users = new CoreClassUsage(base_path(), ProjectRootList::fromComposer(base_path('composer.json')));

        $this->assertNoResults($users->usedByOneDomain());
    }

    public function test_a_class_used_by_core_stays_and_a_class_used_only_by_one_domain_is_reported(): void
    {
        $users = new CoreClassUsage(
            base_path('tests/Fixtures/CoreCodeOfOneDomain'),
            ProjectRootList::fromComposer(base_path('composer.json')),
        );

        $this->assertSame(['App\\OnlyImported' => 'Importer'], $users->usedByOneDomain());
    }
}
