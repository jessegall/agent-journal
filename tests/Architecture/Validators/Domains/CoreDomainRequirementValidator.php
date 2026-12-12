<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A core domain, under domain/Core, requires only other core domains. Each fault is "line<TAB>Domain requires
 * Required".
 *
 * @extends CodeValidator<string>
 */
final readonly class CoreDomainRequirementValidator extends CodeValidator
{
    /**
     * The namespace of the core domains, as its own part of a namespace so a fixture's namespace may hold it.
     */
    private const string CORE_NAMESPACE = '\\Core\\';

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'core-domain-requirement:1';
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $className = $class->namespacedName?->toString() ?? '';
            $requires = $class->getMethod('requires');

            if ($requires === null || ! self::isCore($className)) {
                continue;
            }

            foreach (NodeIndex::findInstanceOf($requires, ClassConstFetch::class) as $required) {
                $name = $required->class instanceof Name ? self::fullNameOf($required->class) : '';

                if (! self::isCore($name)) {
                    $faults[] = "{$required->getStartLine()}\t{$class->name} requires ".basename(str_replace('\\', '/', $name));
                }
            }
        }

        return $faults;
    }

    #[Override]
    public function message(): string
    {
        return 'A core domain requires only core domains: move the required domain under domain/Core, or take the '
            .'requiring domain out of it.';
    }

    /**
     * Whether the class belongs to a core domain.
     */
    private static function isCore(string $class): bool
    {
        return str_contains('\\'.$class, self::CORE_NAMESPACE);
    }

    /**
     * The full name a name in the code stands for.
     */
    private static function fullNameOf(Name $name): string
    {
        $resolved = $name->getAttribute('resolvedName', $name);

        return $resolved instanceof Name ? $resolved->toString() : $name->toString();
    }

    // ----------[ Tests ]----------

    /**
     * A core domain that requires a domain outside core is found, and one that requires core is not.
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
                        'a core domain requiring a domain outside core is found, and one requiring core is not',
                        ['tests/Fixtures/CoreDomainRequirements/Domains.php'],
                        ["15\tStablesDomain requires ZebrasDomain"],
                    ),
                ];
            }
        };
    }
}
