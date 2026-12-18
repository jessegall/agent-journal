<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Reflection\Reflector;
use Override;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Architecture\Support\ScopeMethodReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A scope of a model or a read of a domain API that selects by a record or a value is named for it (forActor,
 * forRun), never of it (ofActor). Each fault is "line<TAB>Class::method".
 *
 * @extends CodeValidator<string>
 */
final readonly class ForScopeNameValidator extends CodeValidator
{
    /**
     * The start of a name that should start with for.
     */
    private const string OF_START = '/^of[A-Z]/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'for-scope-names:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $isModel = ModelClassReader::isModel($class);
            $isApi = self::isDomainApi($file, $class);

            foreach ($class->getMethods() as $method) {
                $isNamedOf = preg_match(self::OF_START, $method->name->toString()) === 1;
                $isRead = ($isModel && self::isScope($method)) || ($isApi && $method->isPublic());

                if ($isNamedOf && $isRead) {
                    $faults[] = "{$method->getStartLine()}\t{$class->name}::{$method->name}";
                }
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Name a scope or an API read for what it selects by, forActor, never ofActor: rename each with php tools/refactor '
            .'rename-member --list=<file of "method <class> ofX forX" lines> --apply, then php tools/refactor scope-stubs --apply';
    }

    /**
     * Whether the method is a scope: marked #[Scope] or named scope<Name>.
     */
    private static function isScope(ClassMethod $method): bool
    {
        return ScopeMethodReader::isMarkedScope($method) || str_starts_with($method->name->toString(), 'scope');
    }

    /**
     * Whether the class is a domain's API.
     */
    private static function isDomainApi(ParsedFile $file, Class_ $class): bool
    {
        $name = $class->namespacedName?->toString() ?? '';

        return $file->reflectorOf($name)
            ->map(static fn (Reflector $reflector): bool => $reflector->implements(DomainApi::class))
            ->getOrElse(false);
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a scope and an API read named of are found; ones named for and a getter ending in of are not',
                        [
                            'tests/Fixtures/ScopeForNames',
                        ],
                        [
                            "24\tShelf::ofRoom",
                            "17\tShelvesApi::ofRoom",
                        ],
                    ),
                ];
            }
        };
    }
}
