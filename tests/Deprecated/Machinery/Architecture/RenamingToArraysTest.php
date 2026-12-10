<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use Tests\Architecture\Support\RenamingToArrayRule;
use Tests\Architecture\TestCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * A Data, Dto or Resource renames its output with #[MapOutputName], never by overriding toArray() only to rename.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every PHP file of the project.')]
final class RenamingToArraysTest extends TestCase
{
    public function test_a_hand_renaming_to_array_is_listed_and_an_attribute_rename_passes(): void
    {
        $this->assertSame(
            ['tests/Deprecated/Fixtures/RenamingToArray/HandRenamedCard.php:19'],
            RenamingToArrayRule::in([base_path('tests/Deprecated/Fixtures/RenamingToArray')]),
        );
    }

    public function test_no_value_of_the_project_renames_its_output_by_hand(): void
    {
        $this->assertNoResults(RenamingToArrayRule::in([app_path(), ...DomainFileReader::domainCode()]));
    }
}
