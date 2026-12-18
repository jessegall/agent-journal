<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\EventPathCounter;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A method of a model that raises more than one event along one path, such as a create that raises ProjectStorageUpdated
 * and ProjectStorageVolumeNamed: it raises the one event that says what happened, which extends the model's Updated
 * event. A branch that returns counts alone, a raise in a loop counts as many, a call of another method of the same
 * record counts what that method raises, and a raise on the record a foreach hands each pass is that record's own event. Each fact is "<line> <Model>::<method> <count>"; each finding is
 * "<file>:<line>  <Model>::<method> raises <count> events".
 *
 * @extends CodeValidator<string>
 */
final readonly class SingleEventValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'single-events:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (ModelClassReader::in($file) as $model) {
            array_push($facts, ...self::factsOf($model));
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $findings = [];

        foreach ($facts as $path => $fileFacts) {
            $relative = substr($path, strlen(base_path()) + 1);

            foreach ($fileFacts as $fact) {
                [$line, $method, $count] = explode("\t", $fact);

                $findings[] = "{$relative}:{$line}\t{$method} raises {$count} events";
            }
        }

        return $findings;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A model\'s create or change raises one event: raise only the event that says what happened, which extends '
            .'the model\'s Updated event, so a listener of every change still hears it (owner 88776).';
    }

    /**
     * The facts of the model's methods that raise more than one event along one path.
     *
     * @param  Class_  $model
     * @return list<string>
     */
    private static function factsOf(Class_ $model): array
    {
        $name = $model->name?->toString() ?? 'class';
        $events = new EventPathCounter($model);
        $facts = [];

        foreach ($model->getMethods() as $method) {
            $count = $events->mostRaisesOf($method);

            if ($count > 1) {
                $facts[] = self::factOf($method, $name, $count);
            }
        }

        return $facts;
    }

    /**
     * The fact of one method that raises too many events.
     */
    private static function factOf(ClassMethod $method, string $model, int $count): string
    {
        return "{$method->getStartLine()}\t{$model}::{$method->name->toString()}\t{$count}";
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'a change that raises two events, also through another method of the record, or one per pass of a loop, is found; one event per path, a loop '
                            .'that returns and a raise on each passed record are not',
                        [
                            'tests/Fixtures/SingleEvents',
                        ],
                        [
                            "tests/Fixtures/SingleEvents/Lamp.php:28\tLamp::light raises 2 events",
                            "tests/Fixtures/SingleEvents/Lamp.php:60\tLamp::lightUp raises 2 events",
                            "tests/Fixtures/SingleEvents/Lamp.php:74\tLamp::lightBulbs raises 2 events",
                            "tests/Fixtures/SingleEvents/Lamp.php:108\tLamp::createLit raises 2 events",
                            "tests/Fixtures/SingleEvents/Lamp.php:120\tLamp::end raises 2 events",
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
