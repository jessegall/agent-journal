<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\Node\UseItem;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\JoinedCastReader;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Fixes what JoinedCastValidator finds: each cast joined with its class becomes ClearableOption::asCast(...) or
 * DataCollection::asCast(...), and a file that imported Spatie's DataCollection imports the journal's. Run as
 * php tools/refactor cast-classes [--apply].
 */
final class CastClassWriter extends RefactorTool
{
    /**
     * The words of the files that can hold such a cast.
     */
    private const array MENTIONS = [
        "::class.':'",
    ];

    /**
     * Spatie's collection of Data, which the journal's extends.
     */
    private const string SPATIE_COLLECTION = 'Spatie\LaravelData\DataCollection';

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->nameCasts(...),
        ];
    }

    /**
     * Rewrites every joined cast through asCast().
     */
    private function nameCasts(CodebaseTree $tree): void
    {
        foreach ($tree->files(self::MENTIONS) as $file) {
            foreach (JoinedCastReader::castsIn($file->statements) as [$join, $cast, $class]) {
                $owner = JoinedCastReader::NAMED_BY[$cast];
                $short = new Name(substr($owner, (int) strrpos($owner, '\\') + 1));

                $file->replace($join, new StaticCall($short, 'asCast', [new Arg($class)]));

                self::importOwner($file, $owner);
            }
        }
    }

    /**
     * Imports the class whose asCast() names the cast, in the place of Spatie's collection when the file imported it.
     */
    private static function importOwner(TreeFile $file, string $owner): void
    {
        foreach ($file->nodesOf(UseItem::class) as $item) {
            if ($item->name->toString() === self::SPATIE_COLLECTION && str_ends_with($owner, '\DataCollection')) {
                $item->name = new Name($owner);

                $file->markChanged();

                return;
            }
        }

        $file->import($owner);
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'a cast joined with its class is named through asCast()',
                        new CastClassWriter(),
                        [
                            'tests/Fixtures/RefactorTools/CastClasses/Shelf.php',
                        ],
                    ),
                ];
            }
        };
    }
}
