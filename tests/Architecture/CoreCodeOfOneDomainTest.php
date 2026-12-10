<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\CoreCodeOfOneDomainValidator;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Tools\CoreClassesIntoTheirDomains;

final class CoreCodeOfOneDomainTest extends TestCase
{
    #[TimeLimit(seconds: 90, reason: 'A cold checkout parses declarations and references across core and the domains.')]
    public function test_core_classes_used_by_one_domain_live_in_that_domain(): void
    {
        $found = ArchitectureTester::findingsOf(CoreCodeOfOneDomainValidator::class);

        $this->assertNoResults(
            array_column($found, 'domain', 'class'),
            ArchitectureTester::messageOf(CoreCodeOfOneDomainValidator::class),
        );
    }

    public function test_a_class_used_by_core_stays_and_a_class_used_only_by_one_domain_is_reported(): void
    {
        $validator = new CoreCodeOfOneDomainValidator(base_path('tests/Fixtures/CoreCodeOfOneDomain'));
        $facts = ArchitectureTester::findingsByFile($validator, $validator->paths());

        $this->assertSame(
            ['App\\OnlyImported' => 'Importer'],
            array_column($validator->validate($facts), 'domain', 'class'),
        );
    }

    public function test_the_tool_moves_exactly_the_class_the_fixture_reports(): void
    {
        $root = base_path('tests/Fixtures/CoreCodeOfOneDomain');
        $validator = new CoreCodeOfOneDomainValidator($root);
        $facts = ArchitectureTester::findingsByFile($validator, $validator->paths());
        $reported = array_column($validator->validate($facts), 'domain', 'class');
        $tree = CodebaseTree::ofProject($root, ['app', 'domain']);

        $moves = new CoreClassesIntoTheirDomains()->movesIn($tree);

        $this->assertSame(array_keys($reported), array_keys($moves));
        $this->assertSame(['App\\OnlyImported' => 'Domain\\Importer\\OnlyImported'], $moves);
    }
}
