<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\RawReflectionScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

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
            $this->findings(new RawReflectionScan(), 'RawReflectionUses.php'),
        );
    }

    public function test_the_wrapper_an_eloquent_record_read_a_factory_and_a_comment_pass(): void
    {
        $scan = new RawReflectionScan();

        $this->assertSame([], [
            ...$this->findings($scan, 'RawReflectionControls.php'),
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
        $files = ScanCache::findingsByFile(new RawReflectionScan(), $paths);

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
        $domainTests = glob(base_path('domain/*/tests'), GLOB_ONLYDIR) ?: [];
        $paths = DomainFileReader::in([...$roots, ...$domainTests]);
        $fixtures = dirname(__DIR__).'/Fixtures/RawReflection/';
        $projectPaths = array_filter($paths, fn (string $path): bool => ! str_starts_with($path, $fixtures));

        return array_values($projectPaths);
    }

    /**
     * @return list<int>
     */
    private function findings(RawReflectionScan $scan, string $fixture): array
    {
        $file = dirname(__DIR__)."/Fixtures/RawReflection/{$fixture}";

        return array_column(ScanCache::findings($scan, [$file]), 'line');
    }
}
