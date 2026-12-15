<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Override;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Tools\CodeGenerator;

/**
 * Generated code is marked: a class written "do not edit by hand" carries #[Generated], and the key of every
 * #[Generated] belongs to a code generator, a CodeGenerator whose key() gives it.
 *
 * @extends CodeValidator<array{type: string, key: string, line: int, path: string}>
 */
final readonly class GeneratedCodeValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * The words a generated class's doc comment holds.
     */
    private const string HAND_EDIT_WARNING = 'do not edit by hand';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'generated-code:2';
    }

    /**
     * The project's code and the refactor tools, where the code generators live.
     */
    #[Override]
    public function paths(): array
    {
        return [
            ...parent::paths(),
            base_path('tools/refactoring/PHP'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            $key = self::generatedKeyOf($class);
            $line = $class->getStartLine();
            $warns = str_contains((string) $class->getDocComment()?->getText(), self::HAND_EDIT_WARNING);

            if ($key !== null) {
                $facts[] = [
                    'type' => 'marked',
                    'key' => $key,
                    'line' => $line,
                    'path' => $file->path,
                ];
            } elseif ($warns) {
                $facts[] = [
                    'type' => 'unmarked',
                    'key' => '',
                    'line' => $line,
                    'path' => $file->path,
                ];
            }

            $generator = $class instanceof Class_ ? self::generatorKeyOf($class) : null;

            if ($generator !== null) {
                $facts[] = [
                    'type' => 'generator',
                    'key' => $generator,
                    'line' => $line,
                    'path' => $file->path,
                ];
            }
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $generators = [];

        foreach ($all as $fact) {
            if ($fact['type'] === 'generator') {
                $generators[] = $fact['key'];
            }
        }

        $findings = [];

        foreach ($all as $fact) {
            if ($fact['type'] === 'unmarked') {
                $findings[] = "{$fact['path']}:{$fact['line']}\tgenerated, but carries no #[Generated]";
            }

            if ($fact['type'] === 'marked' && ! in_array($fact['key'], $generators, true)) {
                $findings[] = "{$fact['path']}:{$fact['line']}\tno generator writes the key {$fact['key']}";
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Mark each generated class with #[Generated(key)] of the CodeGenerator that writes it, and run that generator.';
    }

    /**
     * The key of the class's #[Generated]; none when it carries none.
     */
    private static function generatedKeyOf(ClassLike $class): string|null
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $value = $attribute->args[0]->value ?? null;

                if (self::fullNameOf($attribute->name) === CodeGenerator::ATTRIBUTE && $value instanceof String_) {
                    return $value->value;
                }
            }
        }

        return null;
    }

    /**
     * The key a code generator's key() gives; none for a class that is not a code generator.
     */
    private static function generatorKeyOf(Class_ $class): string|null
    {
        $isGenerator = $class->extends !== null && self::fullNameOf($class->extends) === CodeGenerator::class;
        $statements = $isGenerator ? ($class->getMethod('key')->stmts ?? []) : [];
        $returned = $statements[0] ?? null;
        $value = $returned instanceof Return_ ? $returned->expr : null;

        if ($value instanceof String_) {
            return $value->value;
        }

        return null;
    }

    /**
     * The full name a name in the code stands for.
     */
    private static function fullNameOf(Name $name): string
    {
        $resolved = $name->getAttribute('resolvedName', $name);

        if ($resolved instanceof Name) {
            return $resolved->toString();
        }

        return $name->toString();
    }

    // ----------[ Tests ]----------

    /**
     * A class marked with a key no generator writes, and a generated class without the attribute, are found.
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
                        'a key no generator writes and a generated class without the attribute are found',
                        [
                            'tests/Fixtures/GeneratedCode',
                        ],
                        [
                            "tests/Fixtures/GeneratedCode/CoverApi.php:12\tno generator writes the key cover-api",
                            "tests/Fixtures/GeneratedCode/PageApi.php:10\tgenerated, but carries no #[Generated]",
                        ],
                    ),
                ];
            }
        };
    }
}
