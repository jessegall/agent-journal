<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use App\Support\Reflection\Reflector;
use Spatie\LaravelData\Contracts\BaseData;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\DataClassScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Value objects are Spatie data classes in their subject's Data folder: no Values folder is kept, and every
 * concrete class of a Data folder extends Dto, Data or Resource, a builder of a Data class aside.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every PHP file of the app and the domains.')]
final class DataClassesTest extends TestCase
{
    public function test_a_plain_class_in_a_data_folder_and_any_class_in_a_values_folder_are_named(): void
    {
        $this->assertSame(
            [
                'Tests\\Fixtures\\DataClasses\\Data\\PlainLabel',
                'Tests\\Fixtures\\DataClasses\\Values\\OldLabel',
            ],
            self::faultsIn([base_path('tests/Fixtures/DataClasses')]),
        );
    }

    public function test_every_data_class_is_a_spatie_class_and_no_values_folder_is_left(): void
    {
        $this->assertNoResults(self::faultsIn([app_path(), ...DomainFileReader::domainCode()]));
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function faultsIn(array $folders): array
    {
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(DataClassScan::class, $folders) as $findings) {
            foreach ($findings as $finding) {
                if ($finding['folder'] === 'Values' || ! Reflector::matchesType($finding['class'], BaseData::class)) {
                    $faults[] = $finding['class'];
                }
            }
        }

        sort($faults);

        return $faults;
    }
}
