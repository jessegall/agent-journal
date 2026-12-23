<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Authorization\Authorize;
use Override;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\ClassNameText;

/**
 * Every policy a page, a controller or a tool declares exists: the policy of the model, in Policies beside its Models,
 * has a public method for what is done. Each fault is "Class<TAB>why".
 *
 * @phpstan-type Fact array{0: 'declared'|'decided', 1: string, 2: string}
 *
 * @extends CodeValidator<Fact>
 */
final readonly class PolicyDeclarationValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'policy-declaration:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            foreach (self::decisionsNeededBy($class) as $decision) {
                $facts[] = ['declared', $name, $decision];
            }

            foreach ($class->getMethods() as $method) {
                if (str_ends_with($name, 'Policy') && $method->isPublic()) {
                    $facts[] = ['decided', $name, "{$name}::{$method->name}"];
                }
            }
        }

        return $facts;
    }

    /**
     * @param  array<string, list<Fact>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $decided = [];
        $declared = [];

        foreach (array_merge([], ...array_values($facts)) as [$type, $class, $decision]) {
            if ($type === 'decided') {
                $decided[$decision] = true;
            } else {
                $declared[] = [$class, $decision];
            }
        }

        $faults = [];

        foreach ($declared as [$class, $decision]) {
            if (! isset($decided[$decision])) {
                $faults[] = ClassNameText::shortName($class)."\tneeds ".ClassNameText::shortName($decision).', which is not there';
            }
        }

        sort($faults);

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Give the policy beside the model a public method for what the entry declares: view, create, update, delete or use.';
    }

    /**
     * The policy methods the class asks for through its #[Policy] attributes.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function decisionsNeededBy(Class_ $class): array
    {
        $decisions = [];

        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === 'Policy') {
                    $decisions[] = self::decisionOf($attribute);
                }
            }
        }

        return $decisions;
    }

    /**
     * The policy method an attribute asks for, such as Domain\\Notes\\Policies\\NotePolicy::view.
     */
    private static function decisionOf(Attribute $attribute): string
    {
        [$model, $ability] = [$attribute->args[0]->value ?? null, $attribute->args[1]->value ?? null];

        if (
            ! $model instanceof ClassConstFetch
            || ! $ability instanceof ClassConstFetch
            || ! $model->class instanceof Name
            || ! $ability->name instanceof Identifier
        ) {
            return 'a model and an ability';
        }

        $modelName = $model->class->getAttribute('resolvedName', $model->class)->toString();
        $policy = str_replace('\\Models\\', '\\Policies\\', $modelName).'Policy';

        foreach (Authorize::cases() as $case) {
            if ($case->name === $ability->name->name) {
                return "{$policy}::{$case->value}";
            }
        }

        return $policy;
    }

    // ----------[ Tests ]----------

    /**
     * An entry whose policy lacks the method or is not there at all is found.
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
                        'a declared policy method that is missing is found, and one that is there is not',
                        ['tests/Fixtures/PolicyDeclarations'],
                        ["DeleteNotePage\tneeds NotePolicy::delete, which is not there"],
                    ),
                ];
            }
        };
    }
}
