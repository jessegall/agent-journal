<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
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
 * a state; only a listener marked for an optional domain, which hands the event to that domain's API, may listen to it.
 * Each fault is "Domain<TAB>event".
 *
 * @extends CodeValidator<string>
 */
final readonly class DomainEventListenerValidator extends CodeValidator
{
    private const string LISTENERS = 'listeners';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'own-event-listener:1';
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

                $isDomainEvent = $namespace !== '' && str_starts_with($event, $namespace.'\\');

                if ($isDomainEvent && ! self::bridgesOptionalDomain($item)) {
                    $faults[] = "{$class->name}\t{$event}";
                }
            }
        }

        return $faults;
    }

    /**
     * @param  array<string, list<string>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $faults = array_merge([], ...array_values($facts));

        sort($faults);

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Let the handler of the command do or send what follows; a domain listens only to the events of others.';
    }

    /**
     * Whether every listener of the item is marked for an optional domain: it hands the event to that domain's API, which
     * a handler may not call, and runs only while that domain is on.
     */
    private static function bridgesOptionalDomain(ArrayItem $item): bool
    {
        $listeners = NodeIndex::findInstanceOf([$item->value], ClassConstFetch::class);

        if ($listeners === []) {
            return false;
        }

        foreach ($listeners as $listener) {
            $class = $listener->class instanceof Name ? $listener->class->getAttribute('resolvedName', $listener->class) : null;
            $name = $class instanceof Name ? $class->toString() : '';
            $isMarked = ParsedFile::isLoadable($name) && ParsedFile::reflectionOf($name)->hasAttribute(RequiresOptionalDomain::class);

            if (! $isMarked) {
                return false;
            }
        }

        return true;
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
                        'a domain listening to its own event is found, one listening to another domain is not',
                        [
                            'tests/Fixtures/OwnEventListeners',
                        ],
                        [
                            "ShelvesDomain\tTests\\Fixtures\\OwnEventListeners\\Shelves\\Events\\ShelfCreated",
                        ],
                    ),
                ];
            }
        };
    }
}
