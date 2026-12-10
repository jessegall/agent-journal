<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * What a file says about who makes which record: "declares:Class" for each class it declares and "call:Class::name"
 * for each static call it makes to a named class.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class ChildCreationScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'child-constructions-1';
    }

    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $facts[] = 'declares:'.($class->namespacedName?->toString() ?? '');
        }

        foreach (NodeIndex::findInstanceOf($file->statements, StaticCall::class) as $call) {
            array_push($facts, ...self::callFactsOf($call));
        }

        sort($facts);

        return array_values(array_unique($facts));
    }

    /**
     * @return list<string>
     */
    private static function callFactsOf(StaticCall $call): array
    {
        if (! $call->class instanceof Name || ! $call->name instanceof Identifier || $call->class->isSpecialClassName()) {
            return [];
        }

        return ['call:'.$call->class->toString().'::'.$call->name->toString()];
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                return [new FixtureCase('a child made outside its parents api is found and a constructor the api never calls is not', ['tests/Deprecated/Fixtures/ChildCreations'], ['call:Tests\Fixtures\ChildCreations\Models\Note::copyOf', 'call:Tests\Fixtures\ChildCreations\Models\Note::write', 'declares:Tests\Fixtures\ChildCreations\Handlers\NoteWriter', 'declares:Tests\Fixtures\ChildCreations\Models\Note', 'declares:Tests\Fixtures\ChildCreations\Models\Notebook']), new FixtureCase('no code makes a child outside its parents api', ['tests/Deprecated/Fixtures/ChildCreations'], ['call:Tests\Fixtures\ChildCreations\Models\Note::copyOf', 'call:Tests\Fixtures\ChildCreations\Models\Note::write', 'declares:Tests\Fixtures\ChildCreations\Handlers\NoteWriter', 'declares:Tests\Fixtures\ChildCreations\Models\Note', 'declares:Tests\Fixtures\ChildCreations\Models\Notebook'])];
            }
        };
    }
}
