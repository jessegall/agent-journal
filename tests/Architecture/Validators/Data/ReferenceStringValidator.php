<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use Illuminate\Support\Str;
use Override;
use PhpParser\Node\Identifier;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\DocumentationComment;

/**
 * A value sent to a page that points to a dialog, a component, a form or a menu by a text: a text matches nothing until
 * the page runs, while a reference names the class. Each finding is "line<TAB>Class::$value is a text".
 *
 * @extends CodeValidator<string>
 */
final readonly class ReferenceStringValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * The last words of the names of values that point to something on a page.
     */
    private const array POINTING_WORDS = ['dialog', 'component', 'form', 'menu'];

    /**
     * The types a text is written as.
     */
    private const array TEXT_TYPES = ['string', 'Option<string>'];

    /**
     * The type of a value that is written as anything but a text.
     */
    private const string NO_TEXT = 'mixed';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'reference-strings:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if (! self::isSentToPages($class)) {
                continue;
            }

            $constructor = $class->getMethod('__construct');
            $types = DocumentationComment::parameterTypesOf($constructor?->getDocComment()?->getText() ?? '/** */');

            foreach ($constructor->params ?? [] as $parameter) {
                $name = self::nameOf($parameter);
                $declared = $parameter->type instanceof Identifier ? $parameter->type->toString() : self::NO_TEXT;
                $type = $types[$name] ?? $declared;

                if (self::isPointingName($name) && in_array($type, self::TEXT_TYPES, true)) {
                    $findings[] = "{$parameter->getStartLine()}\t{$class->name}::\${$name} is a text";
                }
            }
        }

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Give it the type of what it points to: DialogReferenceData::to(CreateTaskCommand::class), '
            .'MenuReferenceData::to(RecordMenu::class, $id), a PageComponentData or a CreationFormData.';
    }

    /**
     * Whether the class is a value the frontend has a type of.
     */
    private static function isSentToPages(Class_ $class): bool
    {
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === 'TypeScript') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Whether a value of the name points to something on a page, such as contextMenu.
     */
    private static function isPointingName(string $name): bool
    {
        $lastWord = Str::afterLast(Str::snake($name), '_');

        return in_array($lastWord, self::POINTING_WORDS, true);
    }

    /**
     * The parameter's name without its dollar sign.
     */
    private static function nameOf(Param $parameter): string
    {
        if (is_string($parameter->var->name ?? null)) {
            return $parameter->var->name;
        }

        return '';
    }

    // ----------[ Tests ]----------

    /**
     * A dialog and a menu named by a text are found; a reference, an address and a value no page is sent are not.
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
                        'a dialog and a menu named by a text are found; a reference, an address and a stored value are not',
                        ['tests/Fixtures/ReferenceStrings'],
                        ["25\tButtonData::\$dialog is a text", "26\tButtonData::\$contextMenu is a text"],
                    ),
                ];
            }
        };
    }
}
