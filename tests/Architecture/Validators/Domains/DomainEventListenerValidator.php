<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\Interface_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A domain or an engine part that listens to an event of its own: what follows inside it is done by the handler of the
 * command or by a state, also when it needs an optional domain.
 *
 * @extends CodeValidator<string>
 */
final readonly class DomainEventListenerValidator extends CodeValidator
{
    private const string LISTENERS = 'listeners';

    private const string ENGINE_LISTENERS = 'ENGINE_LISTENERS';

    private const string ENGINE_NAMESPACE = '\\Engine\\';

    private const string INTERFACE_FACT = 'interface';

    private const string ENTRY_FACT = 'entry';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'own-event-listener:4';
    }

    /**
     * Gives the domain listeners as findings, and the interfaces and engine entries as facts the validate() judges.
     *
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
                $event = self::classNameOf($item->key);

                if ($namespace !== '' && str_starts_with($event, $namespace.'\\')) {
                    $line = $item->getStartLine();
                    $faults[] = "{$line}\t{$class->name} listens to {$event}";
                }
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, Interface_::class) as $interface) {
            $faults[] = self::INTERFACE_FACT."\t".($interface->namespacedName?->toString() ?? '');
        }

        foreach (NodeIndex::findInstanceOf($file->statements, ClassConst::class) as $const) {
            foreach ($const->consts as $declared) {
                if ($declared->name->toString() === self::ENGINE_LISTENERS && $declared->value instanceof Array_) {
                    $faults = [...$faults, ...self::engineEntriesOf($declared->value)];
                }
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $findings = [];
        $interfaces = [];
        $entries = [];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            [$kind, $rest] = explode("\t", $fact, 2) + [1 => ''];

            match ($kind) {
                self::INTERFACE_FACT => $interfaces[$rest] = true,
                self::ENTRY_FACT => $entries[] = $rest,
                default => $findings[] = $fact,
            };
        }

        foreach ($entries as $entry) {
            [$line, $event, $listener] = explode("\t", $entry);
            $part = self::partOf($event);

            if ($part !== '' && $part === self::partOf($listener) && ! isset($interfaces[$event])) {
                $findings[] = "{$line}\tEngine listener {$listener} listens to {$event} of its own part {$part}";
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
        return 'Let the handler of the command do or send what follows: a domain and an engine part listen only to the '
            .'events of others. What needs an optional domain is a job marked #[RequiresOptionalDomain] that the handler '
            .'yields.';
    }

    /**
     * The engine entries of one ENGINE_LISTENERS array, as facts: the line, the event and one listener each.
     *
     * @return list<string>
     */
    private static function engineEntriesOf(Array_ $entries): array
    {
        $facts = [];

        foreach ($entries->items as $entry) {
            if (! $entry instanceof ArrayItem || ! $entry->value instanceof Array_) {
                continue;
            }

            $event = self::classNameOf($entry->key);

            foreach ($entry->value->items as $listener) {
                if ($listener instanceof ArrayItem) {
                    $line = $entry->getStartLine();
                    $name = self::classNameOf($listener->value);
                    $facts[] = self::ENTRY_FACT."\t{$line}\t{$event}\t{$name}";
                }
            }
        }

        return $facts;
    }

    /**
     * The class a constant fetch such as Event::class names, resolved; empty for anything else.
     */
    private static function classNameOf(Expr|null $node): string
    {
        if (! $node instanceof ClassConstFetch || ! $node->class instanceof Name) {
            return '';
        }

        $resolved = $node->class->getAttribute('resolvedName', $node->class);

        return $resolved instanceof Name ? $resolved->toString() : '';
    }

    /**
     * The folder of app/Engine a class stands in, such as Shell for App\Engine\Shell\Events\Event; empty outside it.
     */
    private static function partOf(string $class): string
    {
        $marker = strpos($class, self::ENGINE_NAMESPACE);

        if ($marker === false) {
            return '';
        }

        return explode('\\', substr($class, $marker + strlen(self::ENGINE_NAMESPACE)))[0];
    }

    // ----------[ Tests ]----------

    /**
     * A domain that listens to its own event is found; one that listens to another domain's is not. An engine part
     * that listens to an event of its own is found, unless the event is an interface.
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
                $events = 'Tests\\Fixtures\\OwnEventListeners\\Shelves\\Events';
                $engine = 'Tests\\Fixtures\\OwnEngineListeners\\Engine\\Shelves';

                return [
                    new FixtureCase(
                        'own events are found at their registration, including listeners for optional domains',
                        ['tests/Fixtures/OwnEventListeners'],
                        [
                            "20\tShelvesDomain listens to {$events}\\ShelfCreated",
                            "23\tShelvesDomain listens to {$events}\\ShelfDeleted",
                        ],
                    ),
                    new FixtureCase(
                        'an engine listener of its own event is found; one of another part, or of an interface, is not',
                        ['tests/Fixtures/OwnEngineListeners'],
                        [
                            "16\tEngine listener {$engine}\\Listeners\\CutShelf listens to "
                                ."{$engine}\\Events\\ShelfCreated of its own part Shelves",
                        ],
                    ),
                ];
            }
        };
    }
}
