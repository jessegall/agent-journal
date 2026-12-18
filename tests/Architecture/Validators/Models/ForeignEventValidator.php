<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ModelClassReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A model that raises an event named after another model, such as a Project raising StorageOperationCreated: that
 * model's own create or change raises it. A parent that adds or removes a child raises its Added or Removed event. Each fact is "model <Name>" or "raise <line> <Event> <Model>"; each finding
 * is "<file>:<line>  <Model> raises <Event>, the event of <Other>".
 *
 * @extends CodeValidator<string>
 */
final readonly class ForeignEventValidator extends CodeValidator
{
    /**
     * The method a model raises its events with.
     */
    private const string RAISE = 'raise';

    /**
     * The past tenses of attaching a related record, which the parent does with add<Child> and remove<Child>.
     */
    private const array ATTACH_WORDS = [
        'Added',
        'Removed',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'own-events:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (ModelClassReader::in($file) as $model) {
            $name = $model->name?->toString();

            if ($name === null) {
                continue;
            }

            $facts[] = "model\t{$name}";

            array_push($facts, ...self::raisesOf($model, $name));
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $models = [];

        foreach ($facts as $fileFacts) {
            foreach ($fileFacts as $fact) {
                $eventFacts = explode("\t", $fact);

                if ($eventFacts[0] === 'model') {
                    $models[$eventFacts[1]] = true;
                }
            }
        }

        $findings = [];

        foreach ($facts as $path => $fileFacts) {
            $relative = substr($path, strlen(base_path()) + 1);

            foreach ($fileFacts as $fact) {
                $finding = self::findingOf(explode("\t", $fact), $models);

                if ($finding !== null) {
                    $findings[] = "{$relative}:{$finding}";
                }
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
        return 'A model raises only the events about itself: move the raise into the create or change of the model the '
            .'event is named after.';
    }

    /**
     * The raise facts of the model: each $this->raise(new <Event>(...)) with its line.
     *
     * @param  Class_  $model
     * @param  string  $name
     * @return list<string>
     */
    private static function raisesOf(Class_ $model, string $name): array
    {
        $raises = [];

        foreach (NodeIndex::findInstanceOf($model->stmts, MethodCall::class) as $call) {
            $event = self::raisedEventOf($call);

            if ($event !== null) {
                $raises[] = "raise\t{$call->getStartLine()}\t{$event}\t{$name}";
            }
        }

        return $raises;
    }

    /**
     * The short name of the event the call raises; none for any other call.
     */
    private static function raisedEventOf(MethodCall $call): string|null
    {
        $isRaise = $call->name instanceof Identifier && $call->name->toString() === self::RAISE;
        $first = $isRaise && ! $call->isPartialFunctionApplication() ? ($call->getArgs()[0]->value ?? null) : null;

        if ($first instanceof New_ && $first->class instanceof Name) {
            return $first->class->getLast();
        }

        return null;
    }

    /**
     * The fault of a raise fact whose event is named after another model; none for any other fact.
     *
     * @param  list<string>  $eventFacts
     * @param  array<string, true>  $models
     * @return string|null
     */
    private static function findingOf(array $eventFacts, array $models): string|null
    {
        if ($eventFacts[0] !== 'raise') {
            return null;
        }

        [, $line, $event, $model] = $eventFacts;
        $owner = self::ownerOf($event, $models);
        $isAttach = $owner !== null && in_array(substr($event, strlen($owner)), self::ATTACH_WORDS, true);

        if ($isAttach) {
            return null;
        }

        if ($owner !== null && $owner !== $model) {
            return "{$line}\t{$model} raises {$event}, the event of {$owner}";
        }

        return null;
    }

    /**
     * The model the event is named after: the longest model name the event starts with, followed by a word.
     *
     * @param  string  $event
     * @param  array<string, true>  $models
     * @return string|null
     */
    private static function ownerOf(string $event, array $models): string|null
    {
        $owner = null;

        foreach (array_keys($models) as $model) {
            $rest = substr($event, strlen($model));
            $isNamedAfter = str_starts_with($event, $model) && preg_match('/^[A-Z][a-z]+$/', $rest) === 1;

            if ($isNamedAfter && strlen($model) > strlen($owner ?? '')) {
                $owner = $model;
            }
        }

        return $owner;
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
                        'a shelf raising a book\'s event is found; its own event is not',
                        [
                            'tests/Fixtures/OwnEvents',
                        ],
                        [
                            "tests/Fixtures/OwnEvents/Shelf.php:21\tShelf raises BookCreated, the event of Book",
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
