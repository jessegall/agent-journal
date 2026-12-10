<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Http\Attributes\DataResolver;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Property;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The properties that hold a list of list items (a DataCollectionOf a *ListItemData or ListPageItemData) but are not named
 * items or <subject>Items, and those whose resolver is not named <subject>ItemsDataResolver.
 *
 * @extends ArchitectureValidator<array{line: int, fault: string}>
 */
final readonly class ListItemScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'list-items-3';
    }

    public function collect(ParsedFile $file): array
    {
        $holders = [
            ...NodeIndex::findInstanceOf($file->statements, Param::class),
            ...NodeIndex::findInstanceOf($file->statements, Property::class),
        ];
        $results = [];

        foreach ($holders as $holder) {
            $item = self::classNamedBy($holder, 'DataCollectionOf');

            if (self::regexMatch('/List(Page)?ItemData$/', $item) !== 1) {
                continue;
            }

            $name = self::nameOf($holder);

            if ($name !== 'items' && ! str_ends_with($name, 'Items')) {
                $fault = "\${$name} holds list items: name it items or <subject>Items";
                $results[] = ['line' => $holder->getStartLine(), 'fault' => $fault];
            }

            $resolver = self::classNamedBy($holder, class_basename(DataResolver::class));

            if ($resolver !== '' && ! str_ends_with($resolver, 'ItemsDataResolver')) {
                $fault = "{$resolver} resolves list items: name it <subject>ItemsDataResolver";
                $results[] = ['line' => $holder->getStartLine(), 'fault' => $fault];
            }
        }

        return $results;
    }

    private static function nameOf(Param|Property $holder): string
    {
        if ($holder instanceof Property) {
            return $holder->props[0]->name->toString();
        }

        $isNamed = $holder->var instanceof Variable && is_string($holder->var->name);

        return $isNamed ? $holder->var->name : '';
    }

    /**
     * The short name of the class given to the holder's attribute of that name, or an empty string when it has none.
     */
    private static function classNamedBy(Param|Property $holder, string $attributeName): string
    {
        foreach ($holder->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if ($attribute->name->getLast() === $attributeName) {
                    return self::firstClassOf($attribute);
                }
            }
        }

        return '';
    }

    private static function firstClassOf(Attribute $attribute): string
    {
        $first = $attribute->args[0] ?? null;

        if (! $first instanceof Arg || ! $first->value instanceof ClassConstFetch || ! $first->value->class instanceof Name) {
            return '';
        }

        return $first->value->class->getLast();
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a record name and a resolver not named for items are listed', ['tests/Fixtures/ListItems', 'tests/Fixtures/ListItems/NoteLists.php'], [['line' => 15, 'fault' => '$records holds list items: name it items or <subject>Items'], ['line' => 17, 'fault' => 'NotesDataResolver resolves list items: name it <subject>ItemsDataResolver']])];
    }
}
