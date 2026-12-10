<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use App\Http\Pages\ListPage\Contracts\Filter;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * Every class or enum named a filter implements the one Filter contract. Each fault is "line<TAB>class ...".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class FilterContractValidator extends ArchitectureValidator
{
    public function key(): string
    {
        return 'filter-contract:1';
    }

    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $type) {
            $name = $type->namespacedName?->toString();

            if ($name !== null && self::isFilterOutsideContract($name)) {
                $line = $type->getStartLine();
                $faults[] = "{$line}\t{$name} is named a filter but does not implement the Filter contract";
            }
        }

        return $faults;
    }

    public function message(): string
    {
        return 'Make each class named a filter implement the Filter contract.';
    }

    private static function isFilterOutsideContract(string $class): bool
    {
        $isNamedFilter = str_ends_with($class, 'Filter') && $class !== Filter::class;

        return $isNamedFilter && ! ParsedFile::extendsType($class, Filter::class);
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a filter outside the contract is found', ['tests/Fixtures/FiltersExtendFilter'], ['10	Tests\Fixtures\FiltersExtendFilter\DemoOwnerFilter is named a filter but does not implement the Filter contract'])];
    }
}
