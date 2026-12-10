<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Support\Resolver\Attributes\Scoped as ResolverScoped;
use App\Deprecated\Support\Resolver\Contracts\Resolver;
use App\Deprecated\Support\Resolver\Delegates\ModelResolverDelegate;
use App\Deprecated\Support\Resolver\ModelResolver;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use PhpParser\Node\Attribute;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Fixtures\RequestScope\ScopedResolver;

/**
 * @extends ArchitectureValidator<array{line: int, fault: string}>
 */
final readonly class RequestScopeScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'request-scope-5';
    }

    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if ($class->isAbstract() || $class->extends === null || $class->namespacedName === null) {
                continue;
            }

            $name = $class->namespacedName->toString();

            if (! ParsedFile::extendsType($name, FormRequest::class) && ! ParsedFile::extendsType($name, Resolver::class)) {
                continue;
            }

            if (self::isTargetResolver($name) || self::isBuiltByItsMakers($class)) {
                continue;
            }

            $attributes = NodeIndex::findInstanceOf($class->attrGroups, Attribute::class);
            $everyAttribute = NodeIndex::findInstanceOf([$class], Attribute::class);

            $isAttributeClass = array_any($attributes, self::isAttributeMark(...));
            $declaresResolverScopes = array_any($everyAttribute, self::isResolverScope(...));

            if ($isAttributeClass || $declaresResolverScopes) {
                continue;
            }

            if (! array_any($attributes, self::isScopedMark(...))) {
                $findings[] = ['line' => $class->getStartLine(), 'fault' => "Add #[Scoped] to {$name}."];
            }
        }

        return $findings;
    }

    /**
     * Whether the attribute is the container's #[Scoped], which builds the class once per request.
     */
    private static function isScopedMark(Attribute $attribute): bool
    {
        return $attribute->name->toString() === Scoped::class;
    }

    /**
     * Whether the class is a model's target resolver or one of its delegates: its makers build it, never the
     * container, so a scope means nothing to it.
     */
    private static function isTargetResolver(string $class): bool
    {
        return ParsedFile::extendsType($class, ModelResolver::class) || ParsedFile::extendsType($class, ModelResolverDelegate::class);
    }

    /**
     * Whether the mark declares the scopes of the class's resolvers: the resolver factory builds such a class in each
     * entry, so one instance for the whole request would read in the wrong entry.
     */
    private static function isResolverScope(Attribute $attribute): bool
    {
        return $attribute->name->toString() === ResolverScoped::class;
    }

    /**
     * Whether the mark is PHP's #[Attribute]: an attribute class is built by PHP from its declaration, never by the
     * container, so a scope means nothing to it.
     */
    private static function isAttributeMark(Attribute $attribute): bool
    {
        return $attribute->name->toString() === \Attribute::class;
    }

    /**
     * Whether only the class's own makers build it, through a private constructor: the container never does, so a
     * scope means nothing to it.
     */
    private static function isBuiltByItsMakers(Class_ $class): bool
    {
        $constructor = $class->getMethod('__construct');

        return $constructor !== null && $constructor->isPrivate();
    }

    // ----------[ Tests ]----------

    /**
     * The rule's own tests.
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
                return [new FixtureCase('an unscoped request and resolver are reported', ['tests/Deprecated/Fixtures/RequestScope'], [['line' => 9, 'fault' => 'Add #[Scoped] to Tests\Fixtures\RequestScope\UnscopedRequest.'], ['line' => 13, 'fault' => 'Add #[Scoped] to Tests\Fixtures\RequestScope\UnscopedResolver.']])];
            }

            public function test_a_resolver_reads_only_once_even_when_its_value_is_null(): void
            {
                $resolver = new ScopedResolver();

                $this->assertNull($resolver());
                $this->assertNull($resolver->resolve());
                $this->assertSame(1, $resolver->calls);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private static function findingsIn(array $folders): array
            {
                $findings = [];

                foreach (ArchitectureTester::findingsInFolders(RequestScopeScan::class, $folders) as $path => $results) {
                    foreach ($results as $result) {
                        $file = str_replace(base_path().'/', '', $path);
                        $findings[] = "{$file}:{$result['line']} {$result['fault']}";
                    }
                }

                return $findings;
            }
        };
    }
}
