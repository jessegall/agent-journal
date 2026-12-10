<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\InterfacesDeclared;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;

/**
 * An interface lives in a Contracts folder of the domain, the domain part, the core area or the core that uses it; the
 * base event of an Events folder, the interface every event of the folder implements, lives beside them. One outside
 * is kept by its full name.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class InterfaceLocationValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'interface-location:1';
    }

    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Support/InterfacesDeclared.php')];
    }

    public function collect(ParsedFile $file): array
    {
        if (self::isPlaced($file->path)) {
            return [];
        }

        return new InterfacesDeclared()->collect($file);
    }

    public function message(): string
    {
        return 'Move each interface into a Contracts folder of the area that uses it.';
    }

    private static function isPlaced(string $path): bool
    {
        $folder = dirname($path);

        $isInContracts = basename(dirname($folder)) === 'Contracts';

        if ($isInContracts || self::isBaseEvent($path) || self::isSubjectRootContract($path)) {
            return true;
        }

        return basename($folder) === 'Contracts' && basename(dirname($folder)) !== 'app';
    }

    /**
     * An entity or a target in the root of its subject, such as app/Projects/ProjectEntity.php or ProjectTarget.php,
     * or the base Entity and CommandEntity of app and app/Bus.
     */
    private static function isSubjectRootContract(string $path): bool
    {
        $name = basename($path);
        $isNamedForRole = str_ends_with($name, 'Entity.php') || str_ends_with($name, 'Target.php');

        return $isNamedForRole
            && ! in_array(basename(dirname($path)), ['Contracts', 'Events', 'Models', 'Data', 'Dtos'], true);
    }

    /**
     * A file named as a group's base event, such as PlanEvent.php, in a domain's Events folder or a subject folder of
     * Core's.
     */
    private static function isBaseEvent(string $path): bool
    {
        $folder = dirname($path);

        return str_ends_with(basename($path), 'Event.php')
            && (basename($folder) === 'Events' || basename(dirname($folder)) === 'Events');
    }

    // ----------[ Tests ]----------

    /**
     * Every interface of a domain or the core lives in a Contracts folder of the area that uses it.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('an interface outside a contracts folder is named and one inside passes', ['tests/Fixtures/Interfaces'], ['Tests\Fixtures\Interfaces\Loose\PaysOrder'])];
            }

            public function test_an_interface_outside_a_contracts_folder_is_named_and_one_inside_passes(): void
            {
                $this->assertSame(
                    ['Tests\\Fixtures\\Interfaces\\Loose\\PaysOrder'],
                    self::misplacedIn([base_path('tests/Fixtures/Interfaces')]),
                );
            }

            public function test_every_interface_of_the_domains_and_the_core_lies_in_a_contracts_folder(): void
            {
                $misplaced = self::misplacedIn([app_path(), ...DomainFileReader::domainCode()]);

                $this->assertNoResults($misplaced, ArchitectureTester::messageOf(InterfaceLocationValidator::class));
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function misplacedIn(array $folders): array
            {
                $misplaced = [];

                foreach (ArchitectureTester::findingsInFolders(InterfaceLocationValidator::class, $folders) as $names) {
                    array_push($misplaced, ...$names);
                }

                sort($misplaced);

                return $misplaced;
            }
        };
    }
}
