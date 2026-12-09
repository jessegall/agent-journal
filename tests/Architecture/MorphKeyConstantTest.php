<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\MorphKeyScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every morphed Data class of app and the domains names the key its morph() reads in a MORPHED_BY constant, and that
 * constant names a #[PropertyForMorph] property of the class, so renaming the property cannot leave the key stale.
 * The project commandment MorphKeyConstantDetector refuses a written key in morph() itself.
 */
#[TimeLimit(seconds: 15, reason: 'It parses every morphed Data file of app and the domains.')]
final class MorphKeyConstantTest extends TestCase
{
    private const string HOW_TO_FIX = 'Let MORPHED_BY name the #[PropertyForMorph] property: ';

    private const string FIXTURES = 'tests/Fixtures/Architecture/MorphKeys';

    public function test_every_morph_key_constant_names_a_morph_property(): void
    {
        $files = DomainFileReader::in([app_path(), ...DomainFileReader::domainCode()]);
        $results = ArchitectureTester::findings(MorphKeyScan::class, $files);

        $this->assertNoResults($results, self::HOW_TO_FIX.implode("\n", $results));
    }

    public function test_a_constant_that_names_no_morph_property_is_found(): void
    {
        $results = new MorphKeyScan()->collect(ParsedFile::fromPath(base_path(self::FIXTURES.'/StaleMorphKey.php')));

        $this->assertCount(1, $results);
    }

    public function test_a_constant_that_names_a_promoted_morph_property_passes(): void
    {
        $results = new MorphKeyScan()->collect(ParsedFile::fromPath(base_path(self::FIXTURES.'/PromotedMorphKey.php')));

        $this->assertNoResults($results);
    }
}
