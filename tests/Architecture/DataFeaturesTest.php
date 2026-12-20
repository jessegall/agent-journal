<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Support\DataFeatureScan;
use Tests\Architecture\Support\MappedCollectionRule;
use Tests\Architecture\Support\ValueClassFindingReader;
use Tests\Architecture\Validators\CodeStyle\RenamingToArrayScan;
use Tests\Architecture\Validators\Data\ValueConstructorScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Code does not redo by hand what a Spatie Data declares. DataFeatureScan owns appending after export, removing
 * exported keys, eager reads behind a lazy value, empty Optional fields and repeated casts; the other cases stay
 * with their own scans, so each fault has one owner.
 */
final class DataFeaturesTest extends TestCase
{
    /**
     * The fixtures.
     */
    private const string FIXTURES = 'tests/Fixtures/NativeDelivery';

    public function test_calls_that_append_to_a_completed_data_projection_are_found(): void
    {
        $folder = base_path(self::FIXTURES.'/Append');
        $found = ScanCache::findingsInFolders(new DataFeatureScan(), [$folder]);

        $this->assertArrayHasKey("{$folder}/Appending.php", $found);
        $this->assertSame([14], $found["{$folder}/Appending.php"]);
        $this->assertArrayHasKey("{$folder}/DeclaredTitle.php", $found);
        $this->assertSame([], $found["{$folder}/DeclaredTitle.php"]);
    }

    public function test_keys_removed_after_export_are_found_and_the_data_except_passes(): void
    {
        $this->assertFixturePair('Include', 'Unsetting.php', [18, 26]);
    }

    public function test_a_read_before_its_lazy_declaration_is_found_and_a_read_inside_the_callback_passes(): void
    {
        $this->assertFixturePair('Lazy', 'EagerLazy.php', [18]);
    }

    public function test_an_empty_literal_for_an_optional_field_is_found_and_leaving_it_out_passes(): void
    {
        $this->assertFixturePair('Optional', 'EmptyNickname.php', [16]);
    }

    public function test_a_conversion_the_declared_type_already_casts_is_found_and_the_plain_value_passes(): void
    {
        $this->assertFixturePair('Cast', 'ConvertedByHand.php', [17, 18]);
    }

    public function test_a_collection_mapped_by_hand_belongs_to_the_mapped_collection_rule(): void
    {
        $expected = [self::FIXTURES.'/Collection/BookCollection.php:24'];
        $actual = MappedCollectionRule::in([base_path(self::FIXTURES.'/Collection')]);

        $this->assertSame(
            $expected,
            $actual,
        );
    }

    public function test_a_data_reassembled_outside_it_belongs_to_the_value_constructor_scan(): void
    {
        $printer = base_path(self::FIXTURES.'/Construction/ReceiptPrinter.php');
        $passing = base_path(self::FIXTURES.'/Construction/Passing.php');
        $findings = CodeValidatorRegistry::findingsByFile(ValueConstructorScan::class, [$printer, $passing]);
        $methods = array_map(static fn (string $finding) => explode(' ', $finding)[1], $findings[$printer]);

        $this->assertSame(['ReceiptPrinter::printed'], $methods);
        $this->assertSame([], $findings[$passing] ?? []);
    }

    public function test_a_rename_in_to_array_belongs_to_the_renaming_rule(): void
    {
        $expected = [self::FIXTURES.'/Mapping/RenamedByHand.php:17'];

        $actual = ValueClassFindingReader::locationsIn(RenamingToArrayScan::class, [
            base_path(self::FIXTURES.'/Mapping'),
        ]);

        $this->assertSame(
            $expected,
            $actual,
        );
    }

    public function test_the_cases_different_scans_report_are_not_reported_here_too(): void
    {
        $folders = array_map(
            static fn (string $case) => base_path(self::FIXTURES."/{$case}"),
            ['Collection', 'Construction', 'Mapping'],
        );

        $this->assertSame([], array_filter(ScanCache::findingsInFolders(new DataFeatureScan(), $folders)));
    }

    #[TimeLimit(seconds: 40, reason: 'It parses every PHP file of app and the domains and runs five checks on each.')]
    public function test_no_code_of_the_project_redoes_what_its_data_declares(): void
    {
        $found = ScanCache::findingsInFolders(new DataFeatureScan(), [app_path(), ...DomainFileReader::domainCode()]);

        $this->assertNoResults(self::faultLines(array_filter($found)));
    }

    /**
     * @param  string  $case
     * @param  string  $failing
     * @param  list<int>  $lines
     */
    private function assertFixturePair(string $case, string $failing, array $lines): void
    {
        $folder = base_path(self::FIXTURES."/{$case}");
        $found = ScanCache::findingsInFolders(new DataFeatureScan(), [$folder]);

        $this->assertArrayHasKey("{$folder}/{$failing}", $found);
        $this->assertSame($lines, $found["{$folder}/{$failing}"]);
        $this->assertArrayHasKey("{$folder}/Passing.php", $found);
        $this->assertSame([], $found["{$folder}/Passing.php"]);
    }
}
