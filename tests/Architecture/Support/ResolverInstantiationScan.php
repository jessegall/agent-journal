<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * Every class a file makes with new, by its line: what ResolverInstantiationTest reads to find a resolver made with
 * new instead of by the resolver factory.
 *
 * @extends ArchitectureValidator<array{line: int, class: string}>
 */
final readonly class ResolverInstantiationScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'resolver-instantiation-1';
    }

    public function collect(ParsedFile $file): array
    {
        $made = NodeIndex::findInstanceOf($file->statements, New_::class);
        $named = array_filter($made, self::namesItsClass(...));

        return array_values(array_map(self::findingOf(...), $named));
    }

    private static function namesItsClass(New_ $made): bool
    {
        return $made->class instanceof Name;
    }

    /**
     * @return array{line: int, class: string}
     */
    private static function findingOf(New_ $made): array
    {
        $class = $made->class instanceof Name ? $made->class->toString() : '';

        return ['line' => $made->getStartLine(), 'class' => $class];
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a resolver made with new is found and one the factory makes is not', ['tests/Fixtures/ResolverInstantiation'], [['line' => 18, 'class' => 'Tests\Fixtures\ModelQueryOwnership\Resolvers\NoteCountResolver'], ['line' => 28, 'class' => 'App\Support\Resolver\CallbackResolver']]), new FixtureCase('no code makes a resolver with new', ['tests/Fixtures/ResolverInstantiation'], [['line' => 18, 'class' => 'Tests\Fixtures\ModelQueryOwnership\Resolvers\NoteCountResolver'], ['line' => 28, 'class' => 'App\Support\Resolver\CallbackResolver']])];
    }
}
