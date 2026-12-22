<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Override;
use PhpParser\Node\Attribute;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Domains\ScopedRequestWriter;

/**
 * A form request without #[Scoped]. The container makes a new one for every class that asks for it, and each checks the
 * input and looks its record up again; a scoped one is made once for the request. Each fault is "location<TAB>class".
 *
 * @extends CodeValidator<array{location: string, class: string, parent: string}>
 */
final readonly class ScopedRequestValidator extends CodeValidator
{
    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'scoped-requests:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $unmarked = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if ($class->name === null || $class->extends === null || $class->isAbstract() || self::isMarked($class)) {
                continue;
            }

            $unmarked[] = [
                'location' => "{$file->path}:{$class->name->getStartLine()}",
                'class' => $class->name->toString(),
                'parent' => CodebaseTree::resolvedNameOf($class->extends),
            ];
        }

        return $unmarked;
    }

    /**
     * The form requests among the unmarked classes; what a parent extends is read now, as it may have changed since the
     * file was read.
     *
     * @param  array<string, list<array{location: string, class: string, parent: string}>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $faults = [];

        foreach ($facts as $unmarked) {
            foreach ($unmarked as ['location' => $location, 'class' => $class, 'parent' => $parent]) {
                if (self::isFormRequest($parent)) {
                    $faults[] = "{$location}\t{$class}";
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
        return 'Mark each form request with #[Scoped], so it is made once for a request: '
            .'php tools/refactor scoped-requests --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ScopedRequestWriter();
    }

    /**
     * Whether the class is a form request that can be made and does not say it is scoped.
     */
    public static function isUnmarkedRequest(Class_ $class): bool
    {
        if ($class->extends === null || $class->isAbstract() || self::isMarked($class)) {
            return false;
        }

        return self::isFormRequest(CodebaseTree::resolvedNameOf($class->extends));
    }

    /**
     * Whether the class is Laravel's form request or extends it, at any distance.
     */
    private static function isFormRequest(string $class): bool
    {
        return ParsedFile::isLoadable($class) && ParsedFile::reflectionOf($class)->is(FormRequest::class);
    }

    /**
     * Whether the class carries #[Scoped].
     */
    private static function isMarked(Class_ $class): bool
    {
        return array_any($class->attrGroups, static fn (AttributeGroup $group): bool => array_any(
            $group->attrs,
            static fn (Attribute $attribute): bool => CodebaseTree::resolvedNameOf($attribute->name) === Scoped::class,
        ));
    }

    // ----------[ Tests ]----------

    /**
     * A form request without the attribute is found, also through a base; a marked one, a base and another class are not.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * The fixture.
             */
            private const string FIXTURE = 'tests/Fixtures/ScopedRequests/ShelfRequest.php';

            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a form request that is not scoped is found, also when it extends a base of the project',
                        [self::FIXTURE],
                        [
                            self::FIXTURE.":18\tShowShelfRequest",
                            self::FIXTURE.":20\tStoreShelfRequest",
                        ],
                        leftAfterTool: [],
                    ),
                ];
            }
        };
    }
}
