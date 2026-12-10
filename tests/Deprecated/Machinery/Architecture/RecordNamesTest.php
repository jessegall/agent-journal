<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use Tests\Architecture\Support\DeclaredName;
use Tests\Architecture\Support\ProjectNames;
use Tests\Architecture\TestCase;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

final class RecordNamesTest extends TestCase
{
    private const array FORBIDDEN = ['row', 'rows'];

    #[TimeLimit(seconds: 90, reason: 'A cold checkout parses every PHP, TypeScript, Vue and shell declaration.')]
    public function test_names_use_the_record_or_item_vocabulary(): void
    {
        $this->assertNoResults(self::namesWithForbiddenWords(ProjectNames::PROJECT_FOLDERS));
    }

    public function test_a_record_type_and_property_are_named_in_the_findings(): void
    {
        $found = self::namesWithForbiddenWords(['tests/Deprecated/Fixtures/Architecture/Names/Records']);

        $this->assertSame(['AccountRow', 'AccountRow::$accountRow', '$accountRow'], $found);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function namesWithForbiddenWords(array $folders): array
    {
        $names = array_filter(
            ProjectNames::projectNames($folders),
            fn (DeclaredName $name) => array_intersect($name->words(), self::FORBIDDEN) !== [],
        );

        return array_values(array_unique(array_map(fn (DeclaredName $name) => $name->name, $names)));
    }
}
