<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Illuminate\Database\Eloquent\Model;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The tables a project's create migrations make and the concrete models of its Models folders, the facts a test sets
 * against the migrated database: a table a migration makes and keeps is a "created" fact, one it renames away or drops
 * going up a "gone" fact, and each model a "model" fact.
 *
 * @extends ArchitectureValidator<array{kind: string, value: string}>
 */
final readonly class TableModelValidator extends ArchitectureValidator
{
    public function key(): string
    {
        return 'table-models:1';
    }

    public function paths(): array
    {
        return array_map(base_path(...), ['app', 'domain']);
    }

    public function collect(ParsedFile $file): array
    {
        $isMigration = self::regexMatch('#/(?:Database/Migrations|database/migrations)/#', $file->path) === 1;

        if ($isMigration) {
            return self::tablesOf($file->code);
        }

        $isModelFile = self::regexMatch('#/Models/#', $file->path) === 1;
        $isDomainOutsideCode = self::regexMatch('#/domain/[^/]+/(?!src/)#', $file->path) === 1;
        $names = $file->classNames();

        if (! $isModelFile || $isDomainOutsideCode || $names === [] || ! ParsedFile::isExistingClass($names[0])) {
            return [];
        }

        $isConcreteModel = ParsedFile::extendsType($names[0], Model::class)
            && ParsedFile::reflectionOf($names[0])->not()->isAbstract();

        return $isConcreteModel ? [['kind' => 'model', 'value' => $names[0]]] : [];
    }

    public function message(): string
    {
        return 'Give each migrated table an Eloquent model, a Pivot for a pivot table.';
    }

    /**
     * The tables a migration makes and the ones it renames away or drops going up; its down() undoes them.
     *
     * @return list<array{kind: string, value: string}>
     */
    private static function tablesOf(string $text): array
    {
        $upward = self::regexSplit('/function down/', $text, 2)[0];

        self::regexMatchAll("/Schema::create\\('([a-z_]+)'/", $text, $created);
        self::regexMatchAll("/Schema::rename\\('([a-z_]+)', '([a-z_]+)'\\)/", $text, $renamed);
        self::regexMatchAll("/Schema::drop(?:IfExists)?\\('([a-z_]+)'\\)/", $upward, $dropped);

        $facts = [];

        foreach ([...$created[1], ...$renamed[2]] as $table) {
            $facts[] = ['kind' => 'created', 'value' => $table];
        }

        foreach ([...$renamed[1], ...$dropped[1]] as $table) {
            $facts[] = ['kind' => 'gone', 'value' => $table];
        }

        return $facts;
    }
}
