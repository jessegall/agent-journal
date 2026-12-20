<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node;
use PhpParser\Node\Identifier;
use PhpParser\Node\IntersectionType;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\TraitUse;
use PhpParser\Node\UnionType;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Support\LeftOutValue;
use Tests\Architecture\Validators\CodeStyle\OptionParameterValidator;
use Tests\Architecture\Validators\Data\BuildableValueValidator;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\DocumentationComment;
use Tools\Refactoring\PHP\Support\TreeFile;
use Tools\Refactoring\PHP\Tools\CodeGenerator;

/**
 * Writes each #[Buildable] value class its builder: a trait <Class>Builder with builder(), used by the class, and a
 * class <Class>Building with one typed setter per constructor value and build(), which refuses a missing required
 * value and builds the class with ::from(). Both sit in a Builders folder beside the class. Takes no arguments.
 */
final class DataBuilderWriter extends CodeGenerator
{

    // ----------[ Steps ]----------

    /**
     * The most characters the list of required values holds on one line: what a line of 120 leaves beside the constant.
     */
    private const int LIST_WIDTH = 120 - 36;

    /**
     * The folder.
     */
    private const string FOLDER = 'Builders';

    /**
     * The building.
     */
    private const string BUILDING = 'App\Engine\Data\ValueBuilding';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'data-builder';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [$this->writeGenerated(...)];
    }

    /**
     * Has each buildable class use its builder trait and gives the trait and the builder class of every one.
     */
    #[Override]
    protected function generate(CodebaseTree $tree): array
    {
        $files = [];

        foreach ($tree->files('Buildable') as $file) {
            foreach ($file->nodesOf(Class_::class) as $class) {
                $constructor = $class->getMethod('__construct');

                if (! BuildableValueValidator::isMarked($class) || $class->namespacedName === null || $constructor === null) {
                    continue;
                }

                $full = $class->namespacedName->toString();

                $files = [...$files, ...$this->filesOf($file, $class, $full, $constructor->params)];

                self::useBuilderTrait($file, $class, $full);
            }
        }

        return $files;
    }

    /**
     * The names as a list, on one line while the constant that holds it fits in a line.
     *
     * @param  list<string>  $names
     * @return string
     */
    private static function listCode(array $names): string
    {
        $quoted = array_map(static fn (string $name): string => "'{$name}'", $names);
        $line = '['.implode(', ', $quoted).']';

        if (strlen($line) <= self::LIST_WIDTH) {
            return $line;
        }

        return "[\n        ".implode(",\n        ", $quoted).",\n    ]";
    }

    /**
     * Whether ::from() gives the value itself when it is left out: any Option, and in a Data class a list or a switch too.
     */
    private static function isFilledIn(Class_ $class, Param $parameter): bool
    {
        $leftOut = LeftOutValue::ofParameter($parameter);
        $isData = $class->extends !== null && CodebaseTree::resolvedNameOf($class->extends) === 'App\\Engine\\Data\\JournalData';

        return $leftOut !== null && ($isData || $leftOut->is(LeftOutValue::None));
    }

    /**
     * The trait and the builder class of the class, by path.
     *
     * @param  TreeFile  $file
     * @param  Class_  $class
     * @param  string  $full  the class's full name
     * @param  array<Param>  $parameters
     * @return array<string, string>
     */
    private function filesOf(TreeFile $file, Class_ $class, string $full, array $parameters): array
    {
        $short = ClassNameText::shortName($full);
        $namespace = ClassNameText::namespaceOf($full).'\\'.self::FOLDER;
        $folder = dirname($file->path).'/'.self::FOLDER;
        $documentTypes = self::documentTypesOf($class);

        $imports = [CodeGenerator::ATTRIBUTE, 'App\Engine\Data\Exceptions\BuildIncomplete', self::BUILDING, $full];

        $setters = [];
        $required = [];

        foreach ($parameters as $parameter) {
            $name = $parameter->var->name ?? null;

            if (! is_string($name)) {
                continue;
            }

            $documentType = self::isCollection($parameter) ? 'array<mixed>' : ($documentTypes[$name] ?? null);
            $type = self::typeCode($parameter->type, $imports);

            if (OptionParameterValidator::isOption($parameter)) {
                $type = 'mixed';
                $documentType = self::withPlainValue((string) $documentType);
            }

            $setters[] = self::setterCode($name, $type, $documentType, $file, $imports);

            if ($parameter->default === null && ! self::isFilledIn($class, $parameter)) {
                $required[] = $name;
            }
        }

        return [
            "{$folder}/{$short}Builder.php" => self::traitCode($namespace, $short),
            "{$folder}/{$short}Building.php" => self::buildingCode($namespace, $short, $imports, $setters, $required),
        ];
    }

    /**
     * The type of an Option together with the plain value it holds, which ::from() wraps: Option<string>|string.
     */
    private static function withPlainValue(string $optionType): string
    {
        $value = Str::beforeLast(Str::after($optionType, '<'), '>');

        return "{$optionType}|{$value}";
    }

    /**
     * Whether the value is a collection ::from() fills from any items, as #[DataCollectionOf] declares.
     */
    private static function isCollection(Param $parameter): bool
    {
        foreach ($parameter->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === 'DataCollectionOf') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * The doc comment type of each constructor value the class's constructor states, such as list<ChoiceData>, by name.
     *
     * @param  Class_  $class
     * @return array<string, string>
     */
    private static function documentTypesOf(Class_ $class): array
    {
        $comment = $class->getMethod('__construct')?->getDocComment();

        if ($comment === null) {
            return [];
        }

        return DocumentationComment::parameterTypesOf($comment->getText());
    }

    /**
     * The type as code, its class names short and imported.
     *
     * @param  Node|null  $type
     * @param  list<string>  $imports
     * @return string
     */
    private static function typeCode(Node|null $type, array &$imports): string
    {
        if ($type instanceof Name) {
            $class = CodebaseTree::resolvedNameOf($type);

            $imports[] = $class;

            return ClassNameText::shortName($class);
        }

        if ($type instanceof NullableType) {
            return '?'.self::typeCode($type->type, $imports);
        }

        if ($type instanceof UnionType || $type instanceof IntersectionType) {
            $glue = $type instanceof UnionType ? ' | ' : ' & ';
            $members = [];

            foreach ($type->types as $member) {
                $members[] = self::typeCode($member, $imports);
            }

            return implode($glue, $members);
        }

        if ($type instanceof Identifier) {
            return $type->toString();
        }

        return 'mixed';
    }

    /**
     * The setter of one value, with its doc comment type when the constructor states one.
     *
     * @param  string  $name
     * @param  string  $type
     * @param  string|null  $documentType
     * @param  TreeFile  $file
     * @param  list<string>  $imports
     * @return string
     */
    private static function setterCode(string $name, string $type, string|null $documentType, TreeFile $file, array &$imports): string
    {
        $words = Str::lower(Str::headline($name));
        $isNullable = str_starts_with($type, '?') || in_array('null', explode(' | ', $type), true);
        $parameterCode = "{$type} \${$name}";

        if ($isNullable) {
            $parameterCode = "{$parameterCode} = null";
        }

        $pieces = ["    /**\n     * The builder with the {$words} set.\n"];

        if ($documentType !== null) {
            self::importDocumentWords($documentType, $file, $imports);

            $pieces[] = "     *\n     * @param  {$documentType}  \${$name}\n     * @return self\n";
        }

        $pieces[] = "     */\n    public function {$name}({$parameterCode}): self\n    {\n"
            ."        return \$this->with('{$name}', \${$name});\n    }\n";

        return implode($pieces);
    }

    /**
     * Imports each class a doc comment type names, as the value class's file imports it or as it sits beside it.
     *
     * @param  string  $documentType
     * @param  TreeFile  $file
     * @param  list<string>  $imports
     */
    private static function importDocumentWords(string $documentType, TreeFile $file, array &$imports): void
    {
        preg_match_all('/(?<![\\\\\w$])([A-Z][A-Za-z0-9_]*)\b/', $documentType, $words);

        $namespace = $file->namespaceName();

        foreach ($words[1] as $word) {
            $imports[] = $file->imports()[strtolower($word)] ?? self::besideClassOf($word, $namespace);
        }
    }

    /**
     * The full name of a class of the word that stands in the namespace, or in none.
     *
     * @param  string  $word
     * @param  Option<string>  $namespace
     * @return string
     */
    private static function besideClassOf(string $word, Option $namespace = new None()): string
    {
        return implode('\\', [...$namespace, $word]);
    }

    /**
     * The code of the trait that gives the class its builder().
     */
    private static function traitCode(string $namespace, string $short): string
    {
        $attribute = self::attributeLine();
        $attributeClass = CodeGenerator::ATTRIBUTE;

        return "<?php\n\ndeclare(strict_types=1);\n\nnamespace {$namespace};\n\nuse {$attributeClass};\n\n"
            ."/**\n * Gives {$short} its builder; written by data-builder, do not edit by hand.\n */\n"
            ."{$attribute}\ntrait {$short}Builder\n{\n"
            ."    /**\n     * A builder of a {$short}, one value at a time.\n     */\n"
            ."    public static function builder(): {$short}Building\n    {\n        return new {$short}Building();\n    }\n}\n";
    }

    /**
     * The code of the builder class.
     *
     * @param  string  $namespace
     * @param  string  $short
     * @param  list<string>  $imports
     * @param  list<string>  $setters
     * @param  list<string>  $required
     * @return string
     */
    private static function buildingCode(string $namespace, string $short, array $imports, array $setters, array $required): string
    {
        $uses = self::importLines($namespace, $imports);
        $attribute = self::attributeLine();
        $requiredList = self::listCode($required);
        $setterCode = implode("\n", $setters);

        return "<?php\n\ndeclare(strict_types=1);\n\nnamespace {$namespace};\n\n{$uses}\n"
            ."/**\n * Builds a {$short} one value at a time; written by data-builder, do not edit by hand.\n */\n"
            ."{$attribute}\nfinal class {$short}Building extends ValueBuilding\n{\n"
            ."    /**\n     * The values the class cannot be built without.\n     */\n"
            ."    private const array REQUIRED = {$requiredList};\n\n"
            ."{$setterCode}\n"
            ."    /**\n     * The {$short} of the values set; refused while a required value is missing.\n     *\n"
            ."     * @return {$short}\n     *\n     * @throws BuildIncomplete\n     */\n    public function build(): {$short}\n    {\n"
            ."        return \$this->built({$short}::class, self::REQUIRED);\n    }\n}\n";
    }

    /**
     * The use lines of the imports outside the namespace, each once and in order.
     *
     * @param  string  $namespace
     * @param  list<string>  $imports
     * @return string
     */
    private static function importLines(string $namespace, array $imports): string
    {
        $outside = array_filter($imports, static fn (string $class): bool => ClassNameText::namespaceOf($class) !== $namespace);
        $unique = array_values(array_unique($outside));

        sort($unique);

        return implode(array_map(static fn (string $class): string => "use {$class};\n", $unique));
    }

    /**
     * The attribute line that marks a generated file with the data builder's key.
     */
    private static function attributeLine(): string
    {
        $key = self::key();

        return "#[Generated('{$key}')]";
    }

    /**
     * Has the class use its builder trait.
     */
    private static function useBuilderTrait(TreeFile $file, Class_ $class, string $full): void
    {
        $shortName = ClassNameText::shortName($full);
        $short = "{$shortName}Builder";

        foreach ($class->getTraitUses() as $use) {
            foreach ($use->traits as $trait) {
                if ($trait->getLast() === $short) {
                    return;
                }
            }
        }

        $namespace = ClassNameText::namespaceOf($full);

        $file->import("{$namespace}\\".self::FOLDER."\\{$short}");

        $class->stmts = [new TraitUse([new Name($short)]), ...$class->stmts];

        $file->markChanged();
    }

    // ----------[ Tests ]----------

    /**
     * A buildable class gets its trait, its builder class and the use of its trait.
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
                        'a buildable class gets its trait, its builder class and the use of its trait',
                        new DataBuilderWriter(),
                        [
                            'tests/Fixtures/RefactorTools/DataBuilder/ShelfData.php',
                            'tests/Fixtures/RefactorTools/DataBuilder/Builders/ShelfDataBuilder.php',
                            'tests/Fixtures/RefactorTools/DataBuilder/Builders/ShelfDataBuilding.php',
                        ],
                    ),
                ];
            }
        };
    }
}
