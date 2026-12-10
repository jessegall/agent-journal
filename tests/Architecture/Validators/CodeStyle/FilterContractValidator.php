<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\CodeStyle;

use App\Deprecated\Http\Pages\ListPage\Contracts\Filter;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Fixtures\FiltersExtendFilter\DemoOwnerFilter;

/**
 * Every class or enum named a filter implements the one Filter contract. Each fault is "line<TAB>class ...".
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class FilterContractValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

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

    // ----------[ Tests ]----------

    /**
     * Every class or enum named a filter implements the one Filter contract.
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
                return [new FixtureCase('a filter outside the contract is found', ['tests/Deprecated/Fixtures/FiltersExtendFilter'], ['10	Tests\Fixtures\FiltersExtendFilter\DemoOwnerFilter is named a filter but does not implement the Filter contract'])];
            }

            public function test_a_filter_outside_the_contract_is_found(): void
            {
                $findings = self::validatorFindings(FilterContractValidator::class, ['tests/Deprecated/Fixtures/FiltersExtendFilter']);

                $this->assertSame([DemoOwnerFilter::class], self::classesOf($findings));
            }

            public function test_every_filter_implements_the_filter_contract(): void
            {
                $actual = ArchitectureTester::findingsOf(FilterContractValidator::class);

                $this->assertSame(
                    [],
                    $actual,
                );
            }

            /**
             * The class each fault names, in order.
             *
             * @param  array<string, list<mixed>>  $findings
             * @return list<string>
             */
            private static function classesOf(array $findings): array
            {
                $faults = array_merge([], ...array_values($findings));
                $classes = array_map(fn (string $fault) => explode(' ', explode("\t", $fault)[1])[0], $faults);
                sort($classes);

                return $classes;
            }
        };
    }
}
