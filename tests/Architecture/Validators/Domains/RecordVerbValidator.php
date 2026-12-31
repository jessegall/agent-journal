<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Domains\DomainFolder;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainClass;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A command named Create, Update or Delete makes, changes or removes a record: its name ends in a model's name, or in
 * the record its domain is named after, such as a chat. Any other command has the verb of what really happens, such
 * as AnswerQuestion. Each fault is the command's name.
 *
 * @phpstan-type Fact array{0: 'command'|'model', 1: string, 2: string}
 *
 * @extends CodeValidator<Fact>
 */
final readonly class RecordVerbValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * The verbs only a record of that name is created, updated or deleted with.
     */
    private const array RECORD_VERBS = ['Create', 'Update', 'Delete'];

    private const string COMMAND_SUFFIX = 'Command';

    /**
     * The namespaces whose next part names a part of the engine or a made-up domain.
     */
    private const array SUBJECT_ROOTS = ['App\\Engine\\', 'Tests\\Fixtures\\'];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'record-verb:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [base_path('app'), base_path('domain')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';
            $label = $class->name?->toString() ?? '';

            if (str_contains($name, '\\Models\\')) {
                $facts[] = ['model', $label, ''];
            }

            $record = self::recordIn($label);

            if ($record->isDefined() && ! $class->isAbstract()) {
                $facts[] = ['command', $record->get(), self::subjectOf($name)];
            }
        }

        return $facts;
    }

    /**
     * @param  array<string, list<Fact>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $found = array_merge([], ...array_values($facts));
        $models = [];
        $faults = [];

        foreach ($found as [$type, $name]) {
            if ($type === 'model') {
                $models[] = $name;
            }
        }

        foreach ($found as [$type, $name, $subject]) {
            if ($type === 'command' && ! self::isRecord($name, [...$models, $subject])) {
                $faults[] = $name;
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
        return 'Give the command the verb of what really happens, such as AnswerQuestion: Create, Update and Delete are '
            .'for a record with a model of that name. Rename it with php tools/refactor rename --map=<Old>:<New> --apply.';
    }

    /**
     * Whether the name ends in one of the records, alone or as several of them.
     *
     * @param  string  $name
     * @param  list<string>  $records
     * @return bool
     */
    private static function isRecord(string $name, array $records): bool
    {
        $single = Str::singular($name);

        return array_any($records, static fn (string $record): bool => $record !== '' && str_ends_with($single, $record));
    }

    /**
     * What a command named after one of the record verbs does that to; none for any other name.
     *
     * @return Option<string>
     */
    private static function recordIn(string $label): Option
    {
        $verb = array_find(self::RECORD_VERBS, static fn (string $verb): bool => str_starts_with($label, $verb));
        $isCommand = $verb !== null && str_ends_with($label, self::COMMAND_SUFFIX);

        if (! $isCommand || strlen($label) <= strlen($verb) + strlen(self::COMMAND_SUFFIX)) {
            return new None();
        }

        return new Some(substr($label, strlen($verb), -strlen(self::COMMAND_SUFFIX)));
    }

    /**
     * The record the class's domain, or its part of the engine, is named after.
     */
    private static function subjectOf(string $class): string
    {
        if (str_starts_with($class, 'Domain\\') || DomainFolder::isInExtension($class)) {
            return Str::singular(DomainClass::nameIn($class));
        }

        $root = array_find(self::SUBJECT_ROOTS, static fn (string $root): bool => str_starts_with($class, $root));

        if ($root === null) {
            return '';
        }

        return Str::singular(explode('\\', substr($class, strlen($root)))[0]);
    }

    // ----------[ Tests ]----------

    /**
     * A command that creates what is no record is found.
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
                    new FixtureCase(
                        'a created answer is found; a model, several of one, the domain itself and another verb are not',
                        ['tests/Fixtures/RecordVerbs'],
                        ['ShelfAnswer'],
                    ),
                ];
            }
        };
    }
}
