<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use App\Support\Reflection\Reflector;
use Spatie\LaravelData\Contracts\BaseData;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\HandBuiltRequestValueScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A form request that takes a Spatie value extends DataFormRequest, which makes the value from the checked form with
 * the value's own rules, and no request shapes its input by hand where a cast, a transformer or a mapped name belongs.
 */
final class HandBuiltRequestValuesTest extends TestCase
{
    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_request_builds_a_value_field_by_field(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];

        $this->assertNoResults($this->builtValuesIn($folders), 'Extend DataFormRequest and name the value in dataClass(): ');
    }

    public function test_a_value_made_by_hand_and_input_shaped_by_hand_are_listed_and_a_data_form_request_is_not(): void
    {
        $faults = $this->builtValuesIn([base_path('tests/Fixtures/HandBuiltRequestValues')]);
        $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);
        sort($locations);

        $this->assertSame([
            'tests/Fixtures/HandBuiltRequestValues/ShapedStartRequest.php:17',
            'tests/Fixtures/HandBuiltRequestValues/ShapedStartRequest.php:19',
            'tests/Fixtures/HandBuiltRequestValues/StartRequest.php:21',
            'tests/Fixtures/HandBuiltRequestValues/StartRequest.php:21',
            'tests/Fixtures/HandBuiltRequestValues/StartRequest.php:31',
        ], $locations);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function builtValuesIn(array $folders): array
    {
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(HandBuiltRequestValueScan::class, $folders) as $path => $results) {
            foreach ($results as $result) {
                $isShaping = $result['class'] === '';
                $isValue = Reflector::isExistingClass($result['class']) && Reflector::extendsType($result['class'], BaseData::class);

                if ($isShaping || $isValue) {
                    $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['class']} {$result['fault']}";
                }
            }
        }

        return $faults;
    }
}
