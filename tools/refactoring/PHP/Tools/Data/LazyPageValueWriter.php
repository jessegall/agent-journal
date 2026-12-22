<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Data;

use App\Http\Attributes\DataResolver;
use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\IntersectionType;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Property;
use PhpParser\Node\UnionType;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\EagerPageValueReader;
use Tools\Refactoring\PHP\Support\AllowsEveryFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Makes each value a page works out in a get hook a closure the page runs only when it sends the value. Run as
 * php tools/refactor lazy-page-values [--apply].
 */
final class LazyPageValueWriter extends RefactorTool
{

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->writeLazyValues(...)];
    }

    /**
     * Gives each eager value with a one-line get hook the lazy type and the closure; any other value is left for a user.
     */
    #[AllowsEveryFile('a page object is known by what it extends, not by a word')]
    private function writeLazyValues(CodebaseTree $tree): void
    {
        foreach ($tree->files() as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                foreach (EagerPageValueReader::eagerValuesOf($class) as $value) {
                    if ($value instanceof Property) {
                        self::writeLazyValue($file, $value);
                    }
                }
            }
        }
    }

    /**
     * Makes the value of the property lazy, when one expression works it out.
     */
    private static function writeLazyValue(TreeFile $file, Property $property): void
    {
        $hook = $property->hooks[0] ?? null;
        $types = self::typesOf($property);

        if ($types === [] || ! $hook?->body instanceof Expr) {
            return;
        }

        $closure = new ArrowFunction([
            'expr' => $hook->body,
            'returnType' => $property->type,
        ]);

        $isOption = in_array('Option', EagerPageValueReader::membersOf($property->type), true);

        // What an Option holds is sent, or null for none, which only the journal's own closure does.
        $lazyRead = $isOption
            ? new StaticCall(new Name('DataResolver'), 'lazyReadOf', [new Arg($closure)])
            : new StaticCall(new Name('Lazy'), 'closure', [new Arg($closure)]);

        $file->replace($hook->body, $lazyRead);

        $file->replace($property->type, new UnionType([new Name('ClosureLazy'), ...$types]));

        $file->importAll([$isOption ? DataResolver::class : Lazy::class, ClosureLazy::class]);
    }

    /**
     * The names the property's type is made of; none for an untyped one.
     *
     * @param  Property  $property
     * @return array<Identifier|IntersectionType|Name>
     */
    private static function typesOf(Property $property): array
    {
        return match (true) {
            $property->type instanceof UnionType => $property->type->types,
            $property->type instanceof Name, $property->type instanceof Identifier => [$property->type],
            default => [],
        };
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a page with values a get hook works out, and one a resolver gives.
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
                        'an object, a missing value, a text and an Option of a get hook become lazy; a resolved value is left',
                        new LazyPageValueWriter(),
                        ['tests/Fixtures/RefactorTools/LazyPageValues/LetterPage.php'],
                    ),
                ];
            }
        };
    }
}
