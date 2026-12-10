<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use App\Support\Reflection\Reflector;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ClassesDeclared;
use Tests\Architecture\Support\ImportedNameScan;
use Tests\Architecture\Support\TraitInterfaceScan;
use Tests\Architecture\TestCase;
use Tests\Fixtures\TraitInterfaces\Labelled;
use Tests\Fixtures\TraitInterfaces\UnmarkedLabel;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

#[TimeLimit(seconds: 30, reason: 'Reads all production trait uses and their interfaces.')]
final class TraitInterfacesTest extends TestCase
{
    public function test_a_trait_with_a_missing_requirement_is_listed(): void
    {
        $findings = self::missingRequirements([base_path('tests/Deprecated/Fixtures/TraitInterfaces')]);

        $this->assertSame([UnmarkedLabel::class => [Labelled::class]], array_column($findings, 'interfaces', 'trait'));
    }

    public function test_traits_declare_the_interfaces_they_implement(): void
    {
        $this->assertNoResults(self::missingRequirements([app_path(), ...DomainFileReader::domainCode()]));
    }

    /**
     * @param  list<string>  $folders
     * @return list<array{file: string, trait: class-string, interfaces: list<class-string>}>
     */
    private static function missingRequirements(array $folders): array
    {
        $classes = ArchitectureTester::findings(ClassesDeclared::class, DomainFileReader::in($folders));
        $findings = [];

        foreach (TraitInterfaceScan::requiredBy($classes) as $trait => $interfaces) {
            $type = Reflector::of($trait);
            $file = $type->fileName()->getOrElse('');

            if (! array_any($folders, fn (string $folder): bool => str_starts_with($file, $folder.'/'))) {
                continue;
            }

            $comment = $type->documentationComment()->getOrElse('');
            $missing = array_values(array_filter($interfaces, fn (string $interface) => ! self::declaresRequirement(
                $type,
                $comment,
                $interface,
            )));

            if ($missing !== []) {
                $findings[] = [
                    'file' => str_replace(base_path().'/', '', $file),
                    'trait' => $trait,
                    'interfaces' => $missing,
                ];
            }
        }

        return $findings;
    }

    /**
     * The classes the file imports, by the name they are used by.
     *
     * @return array<string, string>
     */
    private static function importedNamesOf(string $file): array
    {
        $imported = [];

        foreach (ArchitectureTester::findings(ImportedNameScan::class, [$file]) as $import) {
            [$alias, $name] = explode('|', $import, 2);
            $imported[$alias] = $name;
        }

        return $imported;
    }

    /** @param Reflector<object> $trait */
    private static function declaresRequirement(Reflector $trait, string $comment, string $interface): bool
    {
        preg_match_all('/@phpstan-require-implements\s+([^\s<]+)/', $comment, $matches);
        $file = $trait->fileName()->get();
        $imported = self::importedNamesOf($file);

        foreach ($matches[1] as $required) {
            $resolved = $imported[$required] ?? $trait->namespaceName().'\\'.$required;

            if (ltrim($required, '\\') === $interface || $resolved === $interface) {
                return true;
            }
        }

        return false;
    }
}
