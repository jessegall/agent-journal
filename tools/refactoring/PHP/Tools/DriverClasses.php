<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools;

use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\DriverKeys;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TakesArguments;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Replaces each string that writes a driver's key with the driver's class (StreamJsonDriver::class), or with the
 * driver asked for its key (StreamJsonDriver::key()) where a --list line names the place as "<file>:<line>", such as a
 * value sent over the wire. A piece a key is built from is left to be fixed by hand, and the rules' own tests, which
 * name the keys their fixtures hold, are left alone.
 */
final class DriverClasses extends RefactorTool implements TakesArguments
{
    /**
     * @param  array<string, true>  $keyPlaces  the places, as "<file>:<line>", that keep the key, asked of the driver
     */
    public function __construct(private readonly array $keyPlaces = []) {}

    public static function fromArguments(array $arguments): static
    {
        $places = array_map(trim(...), $arguments);

        return new self(array_fill_keys($places, true));
    }

    // ----------[ Steps ]----------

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

        foreach ($tree->files() as $file) {
            $drivers = [...$drivers, ...DriverKeys::declaredIn($file->statements)];
        }

        foreach ($tree->files() as $file) {
            $this->replaceIn($file, $drivers, $tree->root());
        }
    }

    /**
     * Replaces each string of the file that is a whole key with its driver.
     *
     * @param  array<string, string>  $drivers  each driver's class by its key
     */
    private function replaceIn(TreeFile $file, array $drivers, string $root): void
    {
        $relative = ltrim(substr($file->path, strlen($root)), '/');

        if (str_starts_with($relative, 'tests/Architecture/')) {
            return;
        }

        foreach (DriverKeys::stringsIn($file->statements) as $string) {
            $class = $drivers[$string->value] ?? null;

            if ($class !== null) {
                $file->import($class);
                $place = "{$relative}:{$string->getStartLine()}";
                $file->replace($string, $this->driverOf($class, $place));
            }
        }
    }

    /**
     * The driver asked for its key at a listed place, and the driver's class anywhere else.
     */
    private function driverOf(string $class, string $place): ClassConstFetch|StaticCall
    {
        $name = new Name(ClassNameText::shortName($class));

        if (isset($this->keyPlaces[$place])) {
            return new StaticCall($name, 'key');
        }

        return new ClassConstFetch($name, 'class');
    }

    // ----------[ Tests ]----------

    /**
     * A written key becomes the driver's class, and a piece a key is built from stays.
     */
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'A written key becomes the driver\'s class; a built piece stays.',
                        new DriverClasses(),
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
