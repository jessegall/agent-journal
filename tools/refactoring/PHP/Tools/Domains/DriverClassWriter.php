<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Domains;

use Override;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\DriverKeyReader;
use Tools\Refactoring\PHP\Support\ArgumentReceiver;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Replaces each string that writes a driver's key with the driver's class, or with StreamJsonDriver::key() where a
 * --list line names the place as "<file>:<line>", such as a value sent over the wire. A built piece of a key and the
 * rules' own tests are left alone.
 */
final class DriverClassWriter extends RefactorTool implements ArgumentReceiver
{
    /**
     * @param  array  $keyLocations
     * @param  array<string, true>  $keyPlaces  the places, as "<file>:<line>", that keep the key, asked of the driver
     */
    public function __construct(private readonly array $keyLocations = []) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function fromArguments(array $arguments): static
    {
        $locations = array_map(trim(...), $arguments);

        return new self(array_fill_keys($locations, true));
    }

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->replaceKeys(...),
        ];
    }

    /**
     * Replaces the written keys of every file with their driver.
     */
    private function replaceKeys(CodebaseTree $tree): void
    {
        $drivers = [];

        foreach ($tree->files('function key(') as $file) {
            $drivers = [
                ...$drivers,
                ...DriverKeyReader::declaredIn($file->statements),
            ];
        }

        foreach ($tree->files(array_keys($drivers)) as $file) {
            $this->replaceIn($file, $drivers, $tree->root());
        }
    }

    /**
     * Replaces each string of the file that is a whole key with its driver.
     *
     * @param  TreeFile  $file
     * @param  array<string, string>  $drivers  each driver's class by its key
     * @param  string  $root
     */
    private function replaceIn(TreeFile $file, array $drivers, string $root): void
    {
        $relative = ltrim(substr($file->path, strlen($root)), '/');

        if (str_starts_with($relative, 'tests/Architecture/')) {
            return;
        }

        foreach (DriverKeyReader::stringsIn($file->statements) as $string) {
            $class = $drivers[$string->value] ?? null;

            if ($class !== null) {
                $file->import($class);

                $location = "{$relative}:{$string->getStartLine()}";

                $file->replace($string, $this->driverOf($class, $location));
            }
        }
    }

    /**
     * The driver asked for its key at a listed place, and the driver's class anywhere else.
     */
    private function driverOf(string $class, string $location): ClassConstFetch|StaticCall
    {
        $name = new Name(ClassNameText::shortName($class));

        if (isset($this->keyLocations[$location])) {
            return new StaticCall($name, 'key');
        }

        return new ClassConstFetch($name, 'class');
    }

    // ----------[ Tests ]----------

    /**
     * A written key becomes the driver's class, and a piece a key is built from stays.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'A written key becomes the driver\'s class; a built piece stays.',
                        new DriverClassWriter(),
                        [
                            'tests/Fixtures/RefactorTools/DriverClasses/Drivers.php',
                            'tests/Fixtures/RefactorTools/DriverClasses/Caller.php',
                        ],
                    ),
                ];
            }
        };
    }
}
