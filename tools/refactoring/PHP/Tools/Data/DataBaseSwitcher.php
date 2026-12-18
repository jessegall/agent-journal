<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Data;

use Override;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Data\DataExitScan;
use Tests\Architecture\Validators\Data\DataExitValidator;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Steps\MoveClassesStep;
use Tools\Refactoring\PHP\Steps\UnusedImportDropper;
use Tools\Refactoring\PHP\Support\AllowsEveryFile;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Fixes what DataExitsTest finds: switches each Spatie value class to the base its values need, then moves it into its
 * subject's Data, Dto or Resources folder, a Dto dropping its Data suffix where the shorter name is free.
 */
final class DataBaseSwitcher extends RefactorTool
{
    /**
     * The base.
     */
    private const string BASE = 'App\\Engine\\Data\\Journal';

    /**
     * Spatie's own bases, which a class not yet on the journal's base still extends.
     */
    private const string SPATIE_BASE = 'Spatie\\LaravelData\\';

    /**
     * The folder of each base inside a subject.
     */
    private const array FOLDERS = [
        'Data' => 'Data',
        'Dto' => 'Dto',
        'Resource' => 'Resources',
    ];

    private readonly string $root;

    /**
     * The base each value class of the tree extends and needs, read once from the tree's files.
     *
     * @var array<string, array{base: string, needed: string, isChange: bool}>
     */
    private array $bases = [];

    // ----------[ Steps ]----------

    public function __construct()
    {
        $this->root = dirname(__DIR__, 5);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->switchBases(...),
            $this->moveToFolders(...),
            UnusedImportDropper::class,
        ];
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function switchBases(CodebaseTree $tree): void
    {
        $this->bases = $this->basesOf($tree);

        foreach ($this->bases as $class => $bases) {
            if ($bases['needed'] !== $bases['base']) {
                $this->switchBase($tree, $class, $bases['base'], $bases['needed']);
            }
        }
    }

    /**
     * @param  CodebaseTree  $tree
     * @return void
     */
    private function moveToFolders(CodebaseTree $tree): void
    {
        $takenNames = self::takenNamesIn($tree);
        $moves = [];

        foreach ($this->bases as $class => $bases) {
            $target = self::homeOf($class, $bases, $takenNames);

            if ($target !== $class) {
                $moves[$class] = $target;
            }
        }

        $moves = self::withoutClashingNames($moves);

        if ($moves !== []) {
            new MoveClassesStep($moves, $this->root)($tree);
        }
    }

    /**
     * Whether the rule judges the file: code the journal runs, never a test or a tool, so a value class a test sends out
     * keeps its base; the tools' own sample files count.
     */
    private static function isJudged(string $path): bool
    {
        $isSample = str_contains($path, '/tests/Fixtures/');
        $isTestOrTool = preg_match('~/(tests|tools)/~', $path) === 1;

        return $isSample || ! $isTestOrTool;
    }

    /**
     * @param  CodebaseTree  $tree
     * @return array<string, array{base: string, needed: string, isChange: bool}>
     */
    #[AllowsEveryFile('it traces where the values of every value class go, through any file')]
    private function basesOf(CodebaseTree $tree): array
    {
        $scan = new DataExitScan();
        $facts = [];

        foreach ($tree->files() as $file) {
            if (self::isJudged($file->path)) {
                $facts[$file->path] = $scan->collect(ParsedFile::fromCode($file->path, $file->committedCode()));
            }
        }

        return DataExitValidator::basesOf($facts);
    }

    /**
     * Makes the class extend the other Spatie base: its extends clause and its import change, nothing else.
     */
    private function switchBase(CodebaseTree $tree, string $class, string $from, string $to): void
    {
        $file = $tree->declaringFileOf($class);
        $declaration = $tree->classDeclaration($class);

        if ($file === null || ! $declaration instanceof Class_ || $declaration->extends === null) {
            fwrite(STDERR, "{$class}: no class of the project that extends {$from}\n");

            return;
        }

        $extends = $declaration->extends;

        $current = CodebaseTree::resolvedNameOf($extends);

        if ($current !== self::BASE.$from && $current !== self::SPATIE_BASE.$from) {
            fwrite(STDERR, "{$class}: does not extend {$from} directly; switch it by hand\n");

            return;
        }

        $declaration->extends = $extends instanceof FullyQualified ? new FullyQualified(self::BASE.$to) : new Name('Journal'.$to);

        if (! $extends instanceof FullyQualified) {
            $file->import(self::BASE.$to);
        }

        $file->markChanged();
    }

    /**
     * The moves with each class keeping its own name where dropping a Data suffix would give two classes one name, such
     * as AssignedPlanList and AssignedPlanListData.
     *
     * @param  array<string, string>  $moves
     * @return array<string, string>
     */
    private static function withoutClashingNames(array $moves): array
    {
        $targets = array_count_values($moves);
        $kept = [];

        foreach ($moves as $class => $target) {
            $kept[$class] = $targets[$target] < 2 ? $target : self::namespaceOf($target).ClassNameText::shortName($class);
        }

        return $kept;
    }

    /**
     * @param  string  $class
     * @return string
     */
    private static function namespaceOf(string $class): string
    {
        return substr($class, 0, (int) strrpos($class, '\\') + 1);
    }

    /**
     * Where the class belongs for the base it needs: a class in a Data, Dto or Resources folder moves to the folder of
     * its base, and a Dto drops a Data suffix unless another class of the project already has that name; any other class
     * stays where it is.
     *
     * @param  string  $class
     * @param  array{base: string, needed: string, isChange: bool}  $bases
     * @param  array<string, true>  $takenNames
     * @return string
     */
    private static function homeOf(string $class, array $bases, array $takenNames): string
    {
        $pieces = explode('\\', $class);
        $folderAt = array_key_last(array_filter($pieces, in_array(?, self::FOLDERS, true)));

        if ($folderAt === null) {
            return $class;
        }

        $pieces[$folderAt] = self::FOLDERS[$bases['needed']];

        $last = array_key_last($pieces);
        $shorter = substr($pieces[$last], 0, -4);
        $isPlainDto = $bases['needed'] === 'Dto' && ! $bases['isChange'];
        $dropsSuffix = $isPlainDto && str_ends_with($pieces[$last], 'Data') && ! isset($takenNames[$shorter]);

        $pieces[$last] = $dropsSuffix ? $shorter : $pieces[$last];

        return implode('\\', $pieces);
    }

    /**
     * The short name of every PHP class file of the tree.
     *
     * @param  CodebaseTree  $tree
     * @return array<string, true>
     */
    #[AllowsEveryFile('it names every class of the codebase so a moved class takes a free name')]
    private static function takenNamesIn(CodebaseTree $tree): array
    {
        $names = [];

        foreach ($tree->files() as $file) {
            $names[basename($file->path, '.php')] = true;
        }

        return $names;
    }

    // ----------[ Tests ]----------

    /**
     * The data-bases tool on a class that needs the Dto base and one that already has it; nothing is written.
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
                        'a value class that never leaves the server switches to the dto base',
                        new DataBaseSwitcher(),
                        [
                            'tests/Fixtures/RefactorTools/DataBases/InternalTotal.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a value class that already has the right base is left alone',
                        new DataBaseSwitcher(),
                        [
                            'tests/Fixtures/RefactorTools/DataBases/InternalCount.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a value class in a data folder that never leaves becomes a dto with a shorter name in the dtos folder',
                        new DataBaseSwitcher(),
                        [
                            'tests/Fixtures/RefactorTools/DataBases/Data/InternalWeightData.php',
                        ],
                    ),
                    new ToolFixtureCase(
                        'a model\'s resource stays where it is while another resource is stored and becomes data',
                        new DataBaseSwitcher(),
                        [
                            'tests/Fixtures/RefactorTools/DataBases/Shelf.php',
                            'tests/Fixtures/RefactorTools/DataBases/Resources/ShelfResource.php',
                            'tests/Fixtures/RefactorTools/DataBases/StoredNote.php',
                            'tests/Fixtures/RefactorTools/DataBases/NoteCard.php',
                        ],
                    ),
                ];
            }
        };
    }
}
