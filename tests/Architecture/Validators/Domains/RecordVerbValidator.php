<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Illuminate\Support\Str;
use Override;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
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
     * A command that creates, updates or deletes, with what it does that to.
     */
    private const string RECORD_VERB = '/^(?:Create|Update|Delete)(\w+)Command$/';

    /**
     * The part of a namespace that names a domain or a part of the engine.
     */
    private const string SUBJECT = '/^(?:Domain\\\\(?:Core\\\\)?|App\\\\Engine\\\\|Tests\\\\Fixtures\\\\)(\w+)/';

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
        return [
            base_path('app'),
            base_path('domain'),
        ];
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
                $facts[] = [
                    'model',
                    $label,
                    '',
                ];
            }

            $verb = self::regexMatch(self::RECORD_VERB, $label, $found);

            if ($verb === 1 && ! $class->isAbstract()) {
                $facts[] = [
                    'command',
                    $found[1],
                    self::subjectOf($name),
                ];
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
     * The record the class's domain, or its part of the engine, is named after.
     */
    private static function subjectOf(string $class): string
    {
        $isFound = self::regexMatch(self::SUBJECT, $class, $found);

        if ($isFound === 1) {
            return Str::singular($found[1]);
        }

        return '';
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
                        [
                            'tests/Fixtures/RecordVerbs',
                        ],
                        [
                            'ShelfAnswer',
                        ],
                    ),
                ];
            }
        };
    }
}
