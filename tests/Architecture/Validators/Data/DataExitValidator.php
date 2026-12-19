<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Fixtures\DataExits\Data\BookcaseLine;
use Tests\Fixtures\DataExits\Data\CartLine;
use Tests\Fixtures\DataExits\Data\OrderRecord;
use Tests\Fixtures\DataExits\Data\OrderSubmission;
use Tests\Fixtures\DataExits\Data\OrderTotal;
use Tests\Fixtures\DataExits\Data\Receipt;
use Tests\Fixtures\DataExits\Data\ReceiptLine;
use Tests\Fixtures\DataExits\Data\RefundRecord;
use Tests\Fixtures\DataExits\Data\ReturnNote;
use Tests\Fixtures\DataExits\Data\ShipmentReceipt;
use Tests\Fixtures\DataExits\Data\SummaryData;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Data\DataBaseSwitcher;

/**
 * A Spatie value class extends the base its values need: a Resource stands for a model and only goes out, a Data goes
 * out otherwise or is stored and read back, and a Dto never leaves the server and is never named Data. A file keeps
 * the shape of each class it declares; the validator follows what the crossing values hold across files.
 *
 * @extends CodeValidator<array{type: string, base: string|null, isTyped: bool, holds: list<string>, parent: string|null, contracts: list<string>, changes: list<string>, returns: array<string, list<string>>, sends: list<string>, stores: list<string>}>
 */
final readonly class DataExitValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'data-exits:5';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        return new DataExitScan()->collect($file);
    }

    /**
     * Each value class whose base is not the one it needs, as "class: base -> needed", and each Dto named as Data, as
     * "class: named Data -> new name", sorted.
     *
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $faults = [];

        foreach (self::basesOf($facts) as $type => $bases) {
            if ($bases['needed'] !== $bases['base']) {
                $faults[] = self::wrongBase($type, $bases['base'], $bases['needed']);
            }

            if ($bases['needed'] === 'Dto' && ! $bases['isChange'] && str_ends_with($type, 'Data')) {
                $faults[] = self::namedData($type);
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
        return 'Switch, rename and move them with php tools/refactor data-bases --apply';
    }

    /**
     * The fault of a value class that extends one base and needs another.
     */
    public static function wrongBase(string $type, string $base, string $needed): string
    {
        return "{$type}: {$base} -> {$needed}";
    }

    /**
     * The fault of a Dto named as Data, with the name it takes.
     */
    public static function namedData(string $type): string
    {
        $name = substr($type, 0, -4);

        return "{$type}: named Data -> {$name}";
    }

    /**
     * Each value class with the base it extends, the base its values need, and whether a command or a model's
     * method takes it, which names it after the change in either base.
     *
     * @param  array<string, list<array{type: string, base: string|null, isTyped: bool, holds: list<string>, parent: string|null, contracts: list<string>, changes: list<string>, returns: array<string, list<string>>, sends: list<string>, stores: list<string>}>>  $facts
     * @return array<string, array{base: string, needed: string, isChange: bool}>
     */
    public static function basesOf(array $facts): array
    {
        $holds = [];
        $subclasses = [];
        $implementers = [];
        $crossing = [];
        $stored = [];
        $changes = [];
        $values = [];
        $returns = [];

        foreach ($facts as $shapes) {
            foreach ($shapes as $shape) {
                array_push($crossing, ...$shape['sends'], ...$shape['stores']);
                array_push($stored, ...$shape['stores']);
                array_push($changes, ...$shape['changes']);

                $returns[$shape['type']] = $shape['returns'];

                if ($shape['parent'] !== null) {
                    $subclasses[$shape['parent']][$shape['type']] = $shape['holds'];
                }

                foreach ($shape['base'] === null ? [] : $shape['contracts'] as $contract) {
                    $implementers[$contract][] = $shape['type'];
                }

                // Only a value carries what it holds across the edge; a service's fields stay behind.
                if ($shape['base'] !== null || $shape['isTyped']) {
                    $holds[$shape['type']] = $shape['holds'];
                }

                if ($shape['isTyped']) {
                    $crossing[] = $shape['type'];
                }

                if ($shape['base'] !== null) {
                    $values[$shape['type']] = $shape;
                }
            }
        }

        $holds = [...$implementers, ...self::includeSubclasses($holds, $subclasses, array_keys($values))];

        $reached = self::reachedFrom(self::resolvedCalls($crossing, $returns), $holds);
        $kept = self::reachedFrom(self::resolvedCalls($stored, $returns), $holds);
        $changed = self::reachedFrom($changes, $holds);
        $modelResources = self::modelResourcesOf($returns);
        $bases = [];

        foreach ($values as $type => $shape) {
            $needed = match (true) {
                // A model's asResource() is the only way its fields leave, so it is a Resource, unless stored and read back.
                isset($modelResources[$type]) && ! isset($kept[$type]) => 'Resource',
                isset($reached[$type]) => 'Data',
                // The values of a change never leave with it, and may come in as a Data or a Dto.
                isset($changed[$type]) && $shape['base'] === 'Data' => 'Data',
                default => 'Dto',
            };

            $bases[$type] = [
                'base' => (string) $shape['base'],
                'needed' => $needed,
                'isChange' => isset($changed[$type]),
            ];
        }

        return $bases;
    }

    /**
     * @param  array<string, list<string>>  $holds
     * @param  array<string, array<string, list<string>>>  $subclasses
     * @param  list<string>  $parents
     * @return array<string, list<string>>
     */
    private static function includeSubclasses(array $holds, array $subclasses, array $parents): array
    {
        $pending = $parents;

        while ($pending !== []) {
            $parent = array_pop($pending);

            foreach ($subclasses[$parent] ?? [] as $type => $fields) {
                $holds[$parent][] = $type;

                $holds[$type] = [...$fields, $parent];

                $pending[] = $type;
            }
        }

        return $holds;
    }

    /**
     * The classes a model's asResource() gives: each stands for its model.
     *
     * @param  array<string, array<string, list<string>>>  $returns
     * @return array<string, true>
     */
    private static function modelResourcesOf(array $returns): array
    {
        $resources = [];

        foreach ($returns as $methods) {
            foreach ($methods['asResource'] ?? [] as $resource) {
                $resources[$resource] = true;
            }
        }

        return $resources;
    }

    /**
     * The crossing classes with each call mark replaced by what that method returns.
     *
     * @param  list<string>  $crossing
     * @param  array<string, array<string, list<string>>>  $returns
     * @return list<string>
     */
    private static function resolvedCalls(array $crossing, array $returns): array
    {
        $resolved = [];

        foreach ($crossing as $type) {
            if (! str_starts_with($type, DataExitScan::CALL_MARK)) {
                $resolved[] = $type;

                continue;
            }

            [$class, $method] = explode('::', substr($type, strlen(DataExitScan::CALL_MARK)));

            array_push($resolved, ...($returns[$class][$method] ?? []));
        }

        return $resolved;
    }

    /**
     * Every class a crossing value is or holds, following what each class holds.
     *
     * @param  list<string>  $crossing
     * @param  array<string, list<string>>  $holds
     * @return array<string, true>
     */
    private static function reachedFrom(array $crossing, array $holds): array
    {
        $reached = [];
        $pending = $crossing;

        while ($pending !== []) {
            $type = array_pop($pending);

            if (isset($reached[$type])) {
                continue;
            }

            $reached[$type] = true;

            array_push($pending, ...($holds[$type] ?? []));
        }

        return $reached;
    }

    /**
     * The tool that fixes what the rule finds.
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new DataBaseSwitcher();
    }

    // ----------[ Tests ]----------

    /**
     * A Spatie value class extends the base its values need: a Resource stands for a model and only goes out,
     * a Data goes out otherwise or is stored, and a Dto never leaves the server and is never named Data.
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
                    new FixtureCase('a crossing dto an internal data a model data and a dto named data are named and the right bases pass', ['tests/Fixtures/DataExits'], [
                        DataExitValidator::wrongBase(BookcaseLine::class, 'Dto', 'Data'),
                        DataExitValidator::wrongBase(CartLine::class, 'Dto', 'Data'),
                        DataExitValidator::wrongBase(OrderRecord::class, 'Data', 'Resource'),
                        DataExitValidator::wrongBase(OrderSubmission::class, 'Dto', 'Data'),
                        DataExitValidator::wrongBase(OrderTotal::class, 'Data', 'Dto'),
                        DataExitValidator::wrongBase(Receipt::class, 'Dto', 'Data'),
                        DataExitValidator::wrongBase(ReceiptLine::class, 'Dto', 'Data'),
                        DataExitValidator::wrongBase(RefundRecord::class, 'Dto', 'Resource'),
                        DataExitValidator::wrongBase(ReturnNote::class, 'Dto', 'Data'),
                        DataExitValidator::wrongBase(ShipmentReceipt::class, 'Dto', 'Data'),
                        DataExitValidator::namedData(SummaryData::class),
                    ], leftAfterTool: []),
                ];
            }

            /**
             * The fixture.
             */
            private const string FIXTURE = 'tests/Fixtures/DataExits';

            public function test_a_crossing_dto_an_internal_data_a_model_data_and_a_dto_named_data_are_named_and_the_right_bases_pass(): void
            {
                $this->assertSame([
                    DataExitValidator::wrongBase(BookcaseLine::class, 'Dto', 'Data'),
                    DataExitValidator::wrongBase(CartLine::class, 'Dto', 'Data'),
                    DataExitValidator::wrongBase(OrderRecord::class, 'Data', 'Resource'),
                    DataExitValidator::wrongBase(OrderSubmission::class, 'Dto', 'Data'),
                    DataExitValidator::wrongBase(OrderTotal::class, 'Data', 'Dto'),
                    DataExitValidator::wrongBase(Receipt::class, 'Dto', 'Data'),
                    DataExitValidator::wrongBase(ReceiptLine::class, 'Dto', 'Data'),
                    DataExitValidator::wrongBase(RefundRecord::class, 'Dto', 'Resource'),
                    DataExitValidator::wrongBase(ReturnNote::class, 'Dto', 'Data'),
                    DataExitValidator::wrongBase(ShipmentReceipt::class, 'Dto', 'Data'),
                    DataExitValidator::namedData(SummaryData::class),
                ], self::fixtureFindings());
            }

            public function test_the_tool_leaves_the_fixture_with_nothing_to_find(): void
            {
                $found = self::findingsAfterTool(new DataBaseSwitcher(), DataExitValidator::class, [self::FIXTURE]);

                $this->assertSame([], $found);
            }

            public function test_every_value_class_of_the_project_extends_the_base_its_values_need(): void
            {
                $found = CodeValidatorRegistry::findingsOf(DataExitValidator::class);

                $this->assertNoResults($found, CodeValidatorRegistry::messageOf(DataExitValidator::class));
            }

            /**
             * What the rule finds in the fixture classes together.
             *
             * @return list<string>
             */
            private static function fixtureFindings(): array
            {
                $facts = CodeValidatorRegistry::findingsByFile(DataExitValidator::class, [base_path(self::FIXTURE)]);

                return new DataExitValidator()->validate($facts);
            }
        };
    }
}
