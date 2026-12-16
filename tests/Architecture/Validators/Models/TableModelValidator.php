<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use App\Engine\Domains\ChildModel;
use App\Engine\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Facades\Schema;
use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The tables a project's create migrations make and the concrete models of its Models folders, the facts a test sets
 * against the migrated database: a table a migration makes and keeps is a "created" fact, one it renames away or drops
 * going up a "gone" fact, and each model a "model" fact.
 *
 * @extends CodeValidator<array{kind: string, value: string}>
 */
final readonly class TableModelValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'table-models:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return array_map(base_path(...), ['app', 'domain']);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $isMigration = self::regexMatch('#/(?:Database/Migrations|database/migrations)/#', $file->path) === 1;

        if ($isMigration) {
            return self::tablesOf($file->code);
        }

        $isModelFile = self::regexMatch('#/Models/#', $file->path) === 1;
        $isDomainOutsideCode = self::regexMatch('#/domain/(?:Core/[^/]+|(?!Core/)[^/]+)/(?!src/)#', $file->path) === 1;
        $names = $file->classNames();

        if (! $isModelFile || $isDomainOutsideCode || $names === [] || ! ParsedFile::isExistingClass($names[0])) {
            return [];
        }

        $isConcreteModel = ParsedFile::extendsType($names[0], Model::class)
            && ParsedFile::reflectionOf($names[0])->not()->isAbstract();

        if ($isConcreteModel) {
            return [
                [
                    'kind' => 'model',
                    'value' => $names[0],
                ],
            ];
        }

        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Give each migrated table an Eloquent model, a Pivot for a pivot table.';
    }

    /**
     * The tables a migration makes and the ones it renames away or drops going up; its down() undoes them.
     *
     * @param  string  $text
     * @return list<array{kind: string, value: string}>
     */
    private static function tablesOf(string $text): array
    {
        $upward = self::regexSplit('/function down/', $text, 2)[0];

        self::regexMatchAll("/Schema::create\\('([a-z_]+)'/", $text, $created);
        self::regexMatchAll("/Schema::rename\\('([a-z_]+)', '([a-z_]+)'\\)/", $text, $renamed);
        self::regexMatchAll("/Schema::drop(?:IfExists)?\\('([a-z_]+)'\\)/", $upward, $dropped);

        $facts = [];

        foreach ([
            ...$created[1],
            ...$renamed[2],
        ] as $table) {
            $facts[] = [
                'kind' => 'created',
                'value' => $table,
            ];
        }

        foreach ([
            ...$renamed[1],
            ...$dropped[1],
        ] as $table) {
            $facts[] = [
                'kind' => 'gone',
                'value' => $table,
            ];
        }

        return $facts;
    }

    // ----------[ Tests ]----------

    /**
     * Every table a create migration makes has a model,
     * and a pivot table's model is a Pivot, judged by the columns of the migrated test database.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            use RefreshHookDatabase;

            /**
             * The model advice.
             */
            private const string MODEL_ADVICE = 'Give each of these tables an Eloquent model.';

            /**
             * The pivot advice.
             */
            private const string PIVOT_ADVICE = 'Make the model of each of these pivot tables extend Pivot, MorphPivot or ChildModel.';

            /**
             * Columns every table may carry besides the references that make it a pivot.
             */
            private const array PIVOT_BOOKKEEPING_COLUMNS = [
                'id',
                'created_at',
                'updated_at',
                'position',
            ];

            public function test_every_migrated_table_has_a_model(): void
            {
                $missing = array_values(array_diff($this->migratedTables(), array_keys($this->modelOfTable())));

                $this->assertNoResults($missing, self::MODEL_ADVICE);
            }

            public function test_every_pivot_table_has_a_pivot_model(): void
            {
                $notPivots = [];

                foreach ($this->modelOfTable() as $table => $model) {
                    if ($this->isPivotTable($table) && ! $this->isPivotModel($model)) {
                        $notPivots[] = "{$table} ({$model})";
                    }
                }

                $this->assertNoResults(
                    $notPivots,
                    self::PIVOT_ADVICE,
                );
            }

            /**
             * Whether the model stands for a joining row: a Pivot, or a domain's child, which joins its root to an actor.
             *
             * @param  class-string<Model>  $model
             * @return bool
             */
            private function isPivotModel(string $model): bool
            {
                $reflector = Reflector::of($model);

                return $reflector->isSubclassOf(Pivot::class) || $reflector->isSubclassOf(ChildModel::class);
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
             * @param  string  $role
             * @return list<string>
             */
            private function valuesOf(string $role): array
            {
                $facts = CodeValidatorRegistry::findingsOf(TableModelValidator::class);

                return array_column(array_filter($facts, fn (array $fact) => $fact['kind'] === $role), 'value');
            }

            /**
             * @return array<string, class-string<Model>>
             */
            private function modelOfTable(): array
            {
                $models = [];

                foreach ($this->valuesOf('model') as $class) {
                    $isModel = Reflector::isStrictSubtype($class, Model::class);

                    $this->assertTrue($isModel, "{$class} is no model");

                    $models[new $class()->getTable()] = $class;
                }

                return $models;
            }
        };
    }
}
