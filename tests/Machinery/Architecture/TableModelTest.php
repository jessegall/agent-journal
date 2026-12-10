<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use App\Support\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Facades\Schema;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Validators\TableModelValidator;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Every table a create migration makes has a model,
 * and a pivot table's model is a Pivot, judged by the columns of the migrated test database.
 */
#[TimeLimit(seconds: 15, reason: 'It parses the project files it judges.')]
final class TableModelTest extends TestCase
{
    use RefreshHookDatabase;

    private const string MODEL_ADVICE = 'Give each of these tables an Eloquent model.';

    private const string PIVOT_ADVICE = 'Make the model of each of these pivot tables extend Pivot or MorphPivot.';

    /**
     * Columns every table may carry besides the references that make it a pivot.
     */
    private const array PIVOT_BOOKKEEPING_COLUMNS = ['id', 'created_at', 'updated_at', 'position'];

    public function test_every_migrated_table_has_a_model(): void
    {
        $missing = array_values(array_diff($this->migratedTables(), array_keys($this->modelOfTable())));

        $this->assertNoResults($missing, self::MODEL_ADVICE);
    }

    public function test_every_pivot_table_has_a_pivot_model(): void
    {
        $notPivots = [];

        foreach ($this->modelOfTable() as $table => $model) {
            if ($this->isPivotTable($table) && ! Reflector::of($model)->isSubclassOf(Pivot::class)) {
                $notPivots[] = "{$table} ({$model})";
            }
        }

        $this->assertNoResults(
            $notPivots,
            self::PIVOT_ADVICE,
        );
    }

    /**
     * @return list<string>
     */
    private function migratedTables(): array
    {
        $tables = $this->valuesOf('created');
        $goneTables = $this->valuesOf('gone');

        return array_values(array_unique(array_diff($tables, $goneTables)));
    }

    /**
     * A table whose columns, besides its key, timestamps and an ordering column, are the required references to the two
     * records it joins: two id columns, each with its type column when that side is polymorphic. A row with a side that
     * may be empty joins nothing, so it is a record of its own.
     */
    private function isPivotTable(string $table): bool
    {
        $columns = array_values(array_diff(Schema::getColumnListing($table), self::PIVOT_BOOKKEEPING_COLUMNS));
        $references = array_filter($columns, fn (string $column) => str_ends_with($column, '_id'));
        $types = array_filter($columns, fn (string $column) => str_ends_with($column, '_type'));
        $matchedTypes = array_filter(
            $types,
            fn (string $type) => in_array(substr($type, 0, -5).'_id', $references, true),
        );

        $optional = array_column(
            array_filter(Schema::getColumns($table), fn (array $column) => $column['nullable']),
            'name',
        );

        return count($references) === 2
            && array_intersect($optional, [...$references, ...$types]) === []
            && count($matchedTypes) === count($types)
            && count($references) + count($types) === count($columns);
    }

    /**
     * What the validator found of one kind: tables created or gone, or model classes.
     *
     * @return list<string>
     */
    private function valuesOf(string $kind): array
    {
        $facts = ArchitectureTester::findingsOf(TableModelValidator::class);

        return array_values(array_column(array_filter($facts, fn (array $fact) => $fact['kind'] === $kind), 'value'));
    }

    /**
     * @return array<string, class-string<Model>>
     */
    private function modelOfTable(): array
    {
        $models = [];

        foreach ($this->valuesOf('model') as $class) {
            $models[new $class()->getTable()] = $class;
        }

        return $models;
    }
}
