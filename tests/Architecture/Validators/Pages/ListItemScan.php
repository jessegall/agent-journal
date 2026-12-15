<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use App\Http\Attributes\DataResolver;
use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\Property;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * The properties that hold a list of list items (a DataCollectionOf a *ListItemData or ListPageItemData) but are not named
 * items or <subject>Items, and those whose resolver is not named <subject>ItemsDataResolver.
 *
 * @extends CodeValidator<array{line: int, fault: string}>
 */
final readonly class ListItemScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'list-items-3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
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

                $results[] = [
                    'line' => $holder->getStartLine(),
                    'fault' => $fault,
                ];
            }

            $resolver = self::classNamedBy($holder, class_basename(DataResolver::class));

            if ($resolver !== '' && ! str_ends_with($resolver, 'ItemsDataResolver')) {
                $fault = "{$resolver} resolves list items: name it <subject>ItemsDataResolver";

                $results[] = [
                    'line' => $holder->getStartLine(),
                    'fault' => $fault,
                ];
            }
        }

        return $results;
    }

    /**
     * @param  Param|Property  $holder
     * @return string
     */
    private static function nameOf(Param|Property $holder): string
    {
        if ($holder instanceof Property) {
            return $holder->props[0]->name->toString();
        }

        $isNamed = $holder->var instanceof Variable && is_string($holder->var->name);

        if ($isNamed) {
            return $holder->var->name;
        }

        return '';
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

    /**
     * @param  Attribute  $attribute
     * @return string
     */
    private static function firstClassOf(Attribute $attribute): string
    {
        $first = $attribute->args[0] ?? null;

        if (! $first instanceof Arg || ! $first->value instanceof ClassConstFetch || ! $first->value->class instanceof Name) {
            return '';
        }

        return $first->value->class->getLast();
    }

    // ----------[ Tests ]----------

    /**
     * A list holds list items: a property that holds a list of *ListItemData is named items, or <subject>Items when a page has
     * several lists, and its resolver is named <subject>ItemsResolver.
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
                    new FixtureCase('a record name and a resolver not named for items are listed', [
                        'tests/Fixtures/ListItems',
                        'tests/Fixtures/ListItems/NoteLists.php',
                    ], [
                        [
                            'line' => 15,
                            'fault' => '$records holds list items: name it items or <subject>Items',
                        ],
                        [
                            'line' => 17,
                            'fault' => 'NotesDataResolver resolves list items: name it <subject>ItemsDataResolver',
                        ],
                    ]),
                ];
            }

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_every_list_of_list_items_is_named_for_its_items(): void
            {
                $folders = [
                    base_path('app'),
                    ...DomainFileReader::domainCode(),
                ];

                $this->assertNoResults($this->faultsIn($folders), 'Name it for its items: ');
            }

            public function test_a_record_name_and_a_resolver_not_named_for_items_are_listed(): void
            {
                $faults = $this->faultsIn([base_path('tests/Fixtures/ListItems')]);
                $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

                $this->assertSame([
                    'tests/Fixtures/ListItems/NoteLists.php:15',
                    'tests/Fixtures/ListItems/NoteLists.php:17',
                ], $locations);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $faults = [];

                foreach (CodeValidatorRegistry::findingsInFolders(ListItemScan::class, $folders) as $path => $results) {
                    $file = str_replace(base_path().'/', '', $path);

                    foreach ($results as $result) {
                        $faults[] = "{$file}:{$result['line']}\t{$result['fault']}";
                    }
                }

                sort($faults);

                return $faults;
            }
        };
    }
}
