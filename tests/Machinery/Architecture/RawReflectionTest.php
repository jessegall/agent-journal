<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\RawReflectionScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Native reflection is used only inside the wrapper's own files: anywhere else a native reflector, or a PHP function
 * that asks about a type by its name, is found with the wrapper call to use; inside those files a public signature
 * naming a native reflector is found, so native handles never leave the wrapper.
 */
#[TimeLimit(seconds: 20, reason: 'It scans PHP source and tests in the app and its domains.')]
final class RawReflectionTest extends TestCase
{
    public function test_native_reflection_is_found_by_its_resolved_name_and_its_receivers_declared_type(): void
    {
        $this->assertSame(
            [18, 23, 28, 33, 34, 38, 40, 45, 52, 57, 65, 70, 71, 72, 73],
            $this->findings(new RawReflectionScan(), 'RawReflectionUse.php'),
        );
    }

    public function test_the_wrapper_an_eloquent_record_read_a_factory_and_a_comment_pass(): void
    {
        $scan = new RawReflectionScan();

        $this->assertSame([], [
            ...$this->findings($scan, 'RawReflectionControl.php'),
            ...$this->findings($scan, 'RawReflectionFactory.php'),
        ]);
    }

    public function test_a_wrapper_file_uses_native_reflection_and_keeps_it_out_of_its_public_signature(): void
    {
        $scan = new RawReflectionScan(['tests/Fixtures/RawReflection/RawReflectionWrapper.php']);

        $this->assertSame([32], $this->findings($scan, 'RawReflectionWrapper.php'));
    }

    public function test_no_code_outside_the_wrapper_uses_native_reflection(): void
    {
        $found = [];
        $paths = self::projectPaths();
        $files = ArchitectureTester::findingsByFile(RawReflectionScan::class, $paths);

        foreach ($files as $path => $findings) {
            foreach ($findings as $finding) {
                $found[] = substr($path, strlen(base_path()) + 1).":{$finding['line']} {$finding['message']}";
            }
        }

        $this->assertNoResults($found, implode("\n", $found));
    }

    /** @return list<string> */
    private static function projectPaths(): array
    {
        $roots = [app_path(), base_path('tests'), ...DomainFileReader::domainCode()];
        $domainTests = DomainFileReader::domainFolders('tests');
        $paths = DomainFileReader::in([...$roots, ...$domainTests]);
        $projectPaths = array_filter($paths, self::isProjectCode(...));

        return array_values($projectPaths);
    }

    /**
     * Whether the file is the project's code, not a fixture that reflects natively on purpose: this rule's own, or
     * the purity rule's, whose impure validator tries every way around the parsed file.
     */
    private static function isProjectCode(string $path): bool
    {
        $fixtures = dirname(__DIR__).'/Fixtures/';

        return ! str_starts_with($path, $fixtures.'RawReflection/') && ! str_starts_with($path, $fixtures.'PureValidators/');
    }

    /**
     * @return list<int>
     */
    private function findings(RawReflectionScan $scan, string $fixture): array
    {
        $file = dirname(__DIR__)."/Fixtures/RawReflection/{$fixture}";

        return array_column(ArchitectureTester::findings($scan, [$file]), 'line');
    }
}
