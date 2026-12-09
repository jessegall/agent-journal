<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Models\Support\Concerns\IsReadOnly;
use App\Support\Reflection\Reflector;
use Illuminate\Database\Eloquent\Model;
use Tests\Architecture\Engine\ArchitectureTester;

/**
 * The table of every model class in a set of files, read from the model itself as Laravel resolves it.
 */
final class ModelTableReader
{
    /**
     * @param  list<string>  $files
     * @return list<TableUse>
     */
    public static function in(array $files): array
    {
        $uses = [];

        foreach (ArchitectureTester::findingsByFile(ClassesDeclared::class, $files) as $path => $classes) {
            foreach ($classes as $name) {
                if (! Reflector::factory()->isSubclassOf($name, Model::class)) {
                    continue;
                }

                $model = Reflector::of($name);

                // A read-only model is a domain's view of a root it requires, and it never writes that table.
                if ($model->isAbstract() || $model->uses(IsReadOnly::class)) {
                    continue;
                }

                $uses[] = new TableUse(
                    $path,
                    $model->startLine(),
                    new $name()->getTable(),
                    TableType::ModelTable,
                );
            }
        }

        return $uses;
    }
}
