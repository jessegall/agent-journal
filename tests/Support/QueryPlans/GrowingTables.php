<?php

declare(strict_types=1);

namespace Tests\Support\QueryPlans;

use App\Engine\Pruning\Contracts\Prunable;
use Illuminate\Support\Str;
use Tests\Architecture\Support\ModelFileList;
use Tests\Architecture\Validators\Models\GrowingTableValidator;

/**
 * The tables that get more rows for as long as the journal is used, in which a query without an index is slower each day.
 */
final class GrowingTables
{
    /**
     * The tables a user or an agent writes that stay small, each with the reason.
     */
    private const array SMALL_FOR_GOOD = [
        'user_instructions' => 'every agent reads each of them at its start, so there are never many',
        'scripts' => 'every script is compiled and held in memory to run it, so there are never many',
    ];

    /**
     * Their names, read from the models once for each process.
     *
     * @var list<string>
     */
    private static array $names = [];

    /**
     * Reads the names from the models, which the first run of a process does before any test is timed.
     */
    public static function read(): void
    {
        if (self::$names !== []) {
            return;
        }

        $models = array_filter(array_map(self::modelIn(...), ModelFileList::all()), self::isGrowing(...));

        self::$names = array_values(array_map(static fn (string $model): string => new $model()->getTable(), $models));
    }

    /**
     * The names of all of them.
     *
     * @return list<string>
     */
    public static function names(): array
    {
        self::read();

        return array_values(array_unique(array_filter(self::$names, self::includes(...))));
    }

    /**
     * Whether the names were read.
     */
    public static function isRead(): bool
    {
        return self::$names !== [];
    }

    /**
     * Whether the table gets more rows with use.
     */
    public static function includes(string $table): bool
    {
        self::read();

        return in_array($table, self::$names, true) && ! array_key_exists($table, self::SMALL_FOR_GOOD);
    }

    /**
     * The class the file of a model holds.
     */
    private static function modelIn(string $file): string
    {
        $place = Str::of($file)->after(base_path().'/')->chopEnd('.php');

        return $place->replace(['/src/', '/'], ['/', '\\'])->ucfirst()->toString();
    }

    /**
     * Whether the model keeps every row a user or an agent makes, or as many as a setting says.
     */
    private static function isGrowing(string $model): bool
    {
        return is_a($model, Prunable::class, true)
            || in_array(class_basename($model), GrowingTableValidator::growing(), true);
    }
}
