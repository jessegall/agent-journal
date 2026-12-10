<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use App\Support\Reflection\Reflector;
use App\Support\Values\Contracts\StringValue;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\StringValueWrapScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A model column or a Data property that holds a string value, such as a profile key, is typed as it through a cast,
 * so no caller wraps it with fromString() where it is read.
 */
#[TimeLimit(seconds: 45, reason: 'It parses every PHP file of the app and the domains.')]
final class StringValueWrapTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/StringValueWraps';

    public function test_a_property_wrapped_in_its_string_value_is_found_and_plain_text_is_not(): void
    {
        $this->assertSame([self::FIXTURES.'/NoteKeyWrap.php:16'], self::wrapsIn([base_path(self::FIXTURES)]));
    }

    public function test_no_caller_wraps_a_property_in_its_string_value(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $this->assertNoResults(self::wrapsIn($folders), 'Type the property as its value object through a cast.');
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function wrapsIn(array $folders): array
    {
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(StringValueWrapScan::class, $folders) as $path => $findings) {
            foreach ($findings as $finding) {
                if (Reflector::extendsType($finding['class'], StringValue::class)) {
                    $relativePath = str_replace(base_path().'/', '', $path);
                    $found[] = $relativePath.':'.$finding['line'];
                }
            }
        }

        sort($found);

        return $found;
    }
}
