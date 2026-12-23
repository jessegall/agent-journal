<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A domain that listens to an event of its own: what follows inside a domain is done by the handler of the command or by
 * a state, also when it needs an optional domain.
 *
 * @extends CodeValidator<string>
 */
final readonly class DomainEventListenerValidator extends CodeValidator
{
    /**
     * The listeners.
     */
    private const string LISTENERS = 'listeners';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'own-event-listener:3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $listeners = str_ends_with($class->name?->toString() ?? '', 'Domain') ? $class->getMethod(self::LISTENERS) : null;

            if ($listeners === null) {
                continue;
            }

            $namespace = $class->namespacedName?->slice(0, -1)?->toString() ?? '';

            foreach (NodeIndex::findInstanceOf($listeners->stmts ?? [], ArrayItem::class) as $item) {
                $event = self::eventOf($item);

                if ($namespace !== '' && str_starts_with($event, $namespace.'\\')) {
                    $line = $item->getStartLine();
                    $faults[] = "{$line}\t{$class->name} listens to {$event}";
                }
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Let the handler of the command do or send what follows; a domain listens only to the events of others. What '
            .'needs an optional domain is a job marked #[RequiresOptionalDomain] that the handler yields.';
    }

    /**
     * The event a listeners() item is for; empty for an item that is a listener.
     */
    private static function eventOf(ArrayItem $item): string
    {
        $key = $item->key;

        if (! $key instanceof ClassConstFetch || ! $key->class instanceof Name) {
            return '';
        }

        $resolved = $key->class->getAttribute('resolvedName', $key->class);

        if ($resolved instanceof Name) {
            return $resolved->toString();
        }

        return '';
    }

    // ----------[ Tests ]----------

    /**
     * A domain that listens to its own event is found; one that listens to another domain's is not.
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
                        'own events are found at their registration, including listeners for optional domains',
                        ['tests/Fixtures/OwnEventListeners'],
                        [
                            "20\tShelvesDomain listens to Tests\\Fixtures\\OwnEventListeners\\Shelves\\Events\\ShelfCreated",
                            "23\tShelvesDomain listens to Tests\\Fixtures\\OwnEventListeners\\Shelves\\Events\\ShelfDeleted",
                        ],
                    ),
                ];
            }
        };
    }
}
