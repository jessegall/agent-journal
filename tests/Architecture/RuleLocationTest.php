<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\DomainFiles;
use Tests\Architecture\Support\RuleLocation;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A validation rule sits in its owner's Data/Validation/Rules folder and a validation attribute in its owner's
 * Data/Attributes/Rules folder, core's under app and a domain's under its own src.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every PHP file of the project.')]
final class RuleLocationTest extends TestCase
{
    private const string FIXTURE_OWNER = 'Tests\\Fixtures\\RuleLocation';

    public function test_a_rule_or_attribute_outside_its_folder_is_listed_and_one_inside_is_not(): void
    {
        $this->assertSame(
            [
                'Tests\\Fixtures\\RuleLocation\\Support\\LooseAttribute belongs in its owner\'s Data\\Attributes\\Rules folder',
                'Tests\\Fixtures\\RuleLocation\\Support\\LooseRule belongs in its owner\'s Data\\Validation\\Rules folder',
            ],
            RuleLocation::misplacedIn([base_path('tests/Fixtures/RuleLocation')], [self::FIXTURE_OWNER]),
        );
    }

    public function test_every_rule_and_attribute_of_the_project_sits_in_its_owners_folder(): void
    {
        $this->assertNoResults(RuleLocation::misplacedIn([app_path(), ...DomainFiles::domainCode()], self::owners()));
    }

    /**
     * @return list<string>
     */
    private static function owners(): array
    {
        $domains = array_map(fn (string $folder) => 'Domain\\'.basename(dirname($folder)), DomainFiles::domainCode());

        return ['App', ...$domains];
    }
}
