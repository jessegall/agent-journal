<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Override;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tests\Architecture\Validators\Models\IdRelationValidator;
use Tools\Refactoring\PHP\Steps\ModelRelationWriter;
use Tools\Refactoring\PHP\Support\ClassNameText;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;

/**
 * Gives each model the relation of every id it holds without one: BelongsToOneActor for actor_id, and a belongsTo
 * named after the column for any other. A model that names another class of the record's short name imports the
 * record's namespace instead; a model that already has a method of that name is left for a hand fix.
 *
 * @phpstan-import-type MissingRelation from IdRelationValidator
 */
final class IdRelationWriter extends RefactorTool
{
    /**
     * The words of the files the facts come from: a migration's constraints and every model, also one that holds no id.
     */
    private const array MENTIONS = [
        'Schema::',
        '\\Models',
    ];

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->writeRelations(...),
        ];
    }

    /**
     * Writes the relation of every id a model holds without one.
     */
    private function writeRelations(CodebaseTree $tree): void
    {
        $facts = [];

        foreach ($tree->files(self::MENTIONS) as $file) {
            array_push($facts, ...IdRelationValidator::factsOf($file->statements, $file->path));
        }

        $methods = [];
        $imports = [];
        $traits = [];

        foreach (IdRelationValidator::missingRelationsOf($facts) as $missing) {
            $path = $tree->declaringFileOf($missing['class'])?->path;

            if ($path === null) {
                continue;
            }

            if ($missing['column'] === IdRelationValidator::ACTOR_COLUMN) {
                $traits[$path][] = BelongsToOneActor::class;

                continue;
            }

            $isNameTaken = $tree->codeOf($path)->filter(self::namesForeignClass(?, $missing['record']))->isDefined();

            if ($this->canWrite($tree, $missing, $isNameTaken)) {
                $name = $isNameTaken ? self::qualifiedNameOf($missing['record']) : ClassNameText::shortName($missing['record']);
                $import = $isNameTaken ? ClassNameText::namespaceOf($missing['record']) : $missing['record'];

                $methods[$path][] = self::relationText($missing['column'], $name, $missing['class']);

                $imports[$path][] = BelongsTo::class;
                $imports[$path][] = $import;
            }
        }

        (new ModelRelationWriter($methods, $imports, $traits))($tree);
    }

    /**
     * Whether the model has no method of the relation's name and can name the record: by its short name, or else by its
     * namespace, which a record beside the model does not allow.
     *
     * @param  CodebaseTree  $tree
     * @param  MissingRelation  $missing
     * @param  bool  $isNameTaken
     * @return bool
     */
    private function canWrite(CodebaseTree $tree, array $missing, bool $isNameTaken): bool
    {
        $declaration = $tree->classDeclaration($missing['class']);
        $short = ClassNameText::shortName($missing['record']);
        $isRecordName = ClassNameText::shortName($missing['class']) === $short && $missing['class'] !== $missing['record'];
        $isBeside = ClassNameText::namespaceOf($missing['class']) === ClassNameText::namespaceOf($missing['record']);
        $canName = ! $isRecordName && ! ($isNameTaken && $isBeside);

        return $declaration?->getMethod(self::relationNameOf($missing['column'])) === null && $canName;
    }

    /**
     * Whether the code imports another class of the record's short name.
     */
    private static function namesForeignClass(string $code, string $record): bool
    {
        $short = preg_quote(ClassNameText::shortName($record), '/');
        $quotedRecord = preg_quote($record, '/');

        return preg_match('/\nuse (?!'.$quotedRecord.';)[A-Za-z\\\\]+\\\\'.$short.';\n/', $code) === 1;
    }

    /**
     * The record's name after the last part of its namespace, such as Models\Actor, for a model that names another
     * class of its short name.
     */
    private static function qualifiedNameOf(string $record): string
    {
        $namespace = ClassNameText::shortName(ClassNameText::namespaceOf($record));

        return $namespace.'\\'.ClassNameText::shortName($record);
    }

    /**
     * The relation's name: the column without its _id, in camel case.
     */
    private static function relationNameOf(string $column): string
    {
        return Str::camel(Str::beforeLast($column, '_id'));
    }

    /**
     * The belongsTo method, written as a model writes its relations, naming the record as the model may.
     */
    private static function relationText(string $column, string $short, string $model): string
    {
        $name = self::relationNameOf($column);
        $record = Str::lower(Str::headline($name));
        $holder = Str::lower(Str::headline(ClassNameText::shortName($model)));

        return "    /**\n"
            ."     * The {$record} of the {$holder}.\n"
            ."     *\n"
            ."     * @return BelongsTo<{$short}, \$this>\n"
            ."     */\n"
            ."    public function {$name}(): BelongsTo\n"
            ."    {\n"
            ."        return \$this->belongsTo({$short}::class);\n"
            ."    }\n";
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'an actor_id gets BelongsToOneActor and another id a belongsTo named after its column, by its namespace where another class has its name; a taken method name, or a taken name beside the record, is left',
                        new IdRelationWriter(),
                        [
                            'tests/Fixtures/RefactorTools/IdRelations/database/migrations/2026_01_01_000000_create_lamps.php',
                            'tests/Fixtures/RefactorTools/IdRelations/Models/Lamp.php',
                            'tests/Fixtures/RefactorTools/IdRelations/Models/Room.php',
                            'tests/Fixtures/RefactorTools/IdRelations/Models/Shade.php',
                            'tests/Fixtures/RefactorTools/IdRelations/Houses/Models/Curtain.php',
                        ],
                    ),
                ];
            }
        };
    }
}
