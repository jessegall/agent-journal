<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use App\States\Contracts\Events\Event;
use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\ReflectedProperty;
use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Eloquent\Model;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayItem;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Return_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\EventCallScan;
use Tests\Architecture\Support\EventRole;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every place the code sends an event, against each event's expected builders: a migrated row fact is raised only by
 * its owning model method and every other event from the files its area's list in tests/Architecture/EventOwners
 * names. A list is read as the code it is: a returned array of events with their role, owners and builders. A fact
 * two transitions establish names both.
 *
 * @phpstan-type Send array{
 *     type: 'send', path: string, line: int, site: string, call: string, event: class-string
 * }
 * @phpstan-type Expectation array{
 *     type: 'expected', event: class-string, role: string, migrated: bool, owners: list<string>,
 *     builders: list<string>, hasSample: bool
 * }
 *
 * @extends ArchitectureValidator<Send|Expectation>
 */
final readonly class EventOwnerValidator extends ArchitectureValidator
{
    /**
     * The file that releases migrated facts after the commit, the one place allowed to send them; a fact with no row
     * to raise on is deferred with $this->afterCommit(...), which counts as its producer's send.
     */
    private const string BUS_PUBLISHER = 'app/Bus/Publication.php';

    private const string EXPECTED_LISTS = 'tests/Architecture/EventOwners';

    /**
     * The kinds of property a migrated fact may not hold, since it is released after the command ends.
     */
    private const array UNSERIALIZABLE = [Model::class, Container::class, Closure::class];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'event-owner:1';
    }

    public function paths(): array
    {
        return [...parent::paths(), base_path(self::EXPECTED_LISTS)];
    }

    public function collect(ParsedFile $file): array
    {
        return [...$this->sendsOf($file), ...$this->expectationsOf($file)];
    }

    public function validate(array $facts): array
    {
        $sends = [];
        $expected = [];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            if ($fact['type'] === 'send') {
                $sends[] = $fact;

                continue;
            }

            $expected[$fact['event']] = $fact;
        }

        $violations = [];

        foreach ($sends as $send) {
            $violation = $this->violationOf($send, $expected[$send['event']] ?? null);

            if ($violation !== null) {
                $violations[] = $violation;
            }
        }

        foreach ($expected as $expectation) {
            $missing = $this->missingBuilders($expectation, $sends);
            array_push($violations, ...$missing, ...$this->payloadFaults($expectation));
        }

        return $violations;
    }

    public function message(): string
    {
        return 'Send each event only from its expected producer, as its area list in '
            .self::EXPECTED_LISTS.' names it.';
    }

    /**
     * Each place the file raises an event of the project.
     *
     * @return list<Send>
     */
    private function sendsOf(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);
        $sends = [];

        foreach (EventCallScan::of($file) as $call) {
            $event = $call->eventClass;

            if (! $call->raises || $event === null || ! ParsedFile::extendsType($event, Event::class)) {
                continue;
            }

            $sends[] = [
                'type' => 'send',
                'path' => $path,
                'line' => $call->line,
                'site' => $call->site,
                'call' => $call->call,
                'event' => $event,
            ];
        }

        return $sends;
    }

    /**
     * The events an area list names, when the file is one: a returned array whose entries hold an event role.
     *
     * @return list<Expectation>
     */
    private function expectationsOf(ParsedFile $file): array
    {
        $expectations = [];

        foreach ($file->statements as $statement) {
            if (! $statement instanceof Return_ || ! $statement->expr instanceof Expr\Array_) {
                continue;
            }

            foreach ($statement->expr->items as $item) {
                $expectation = $this->expectationOf($item);

                if ($expectation !== null) {
                    $expectations[] = $expectation;
                }
            }
        }

        return $expectations;
    }

    /**
     * @return Expectation|null
     */
    private function expectationOf(ArrayItem $item): array|null
    {
        $isEvent = $item->key instanceof ClassConstFetch && $item->key->class instanceof Name;

        if (! $isEvent || ! $item->value instanceof Expr\Array_) {
            return null;
        }

        $fields = $this->fieldsOf($item->value);
        $role = $fields['role'] ?? null;

        if (! $role instanceof ClassConstFetch || ! $role->name instanceof Identifier) {
            return null;
        }

        $migrated = ($fields['migrated'] ?? null) instanceof ConstFetch
            && $fields['migrated']->name->toLowerString() === 'true';

        return [
            'type' => 'expected',
            'event' => $this->nameOf($item->key->class),
            'role' => $role->name->toString(),
            'migrated' => $migrated,
            'owners' => $this->stringsOf($fields['owner'] ?? null),
            'builders' => $this->stringsOf($fields['builders'] ?? null),
            'hasSample' => isset($fields['sample']),
        ];
    }

    /**
     * The values of an entry by their string keys.
     *
     * @return array<string, Expr>
     */
    private function fieldsOf(Expr\Array_ $entry): array
    {
        $fields = [];

        foreach ($entry->items as $field) {
            if ($field->key instanceof String_) {
                $fields[$field->key->value] = $field->value;
            }
        }

        return $fields;
    }

    /**
     * The strings a value lists: one string, or each string of a list.
     *
     * @return list<string>
     */
    private function stringsOf(Expr|null $value): array
    {
        if ($value instanceof String_) {
            return [$value->value];
        }

        if (! $value instanceof Expr\Array_) {
            return [];
        }

        $strings = [];

        foreach ($value->items as $item) {
            if ($item->value instanceof String_) {
                $strings[] = $item->value->value;
            }
        }

        return $strings;
    }

    private function nameOf(Name $name): string
    {
        $resolved = $name->getAttribute('resolvedName');

        return $resolved instanceof Name ? $resolved->toString() : $name->toString();
    }

    /**
     * @param  Send  $send
     * @param  Expectation|null  $expectation
     */
    private function violationOf(array $send, array|null $expectation): string|null
    {
        $line = $this->lineOf($send);

        if ($expectation === null) {
            return "{$line}: no list of ".self::EXPECTED_LISTS.' names this event';
        }

        if ($this->isMigratedFact($expectation)) {
            $isOwner = $send['call'] === '->raise()' && in_array($send['site'], $expectation['owners'], true);
            $owner = implode(' or ', $expectation['owners']);

            return $isOwner || $send['path'] === self::BUS_PUBLISHER
                ? null
                : "{$line}, a migrated fact: only {$owner} raises it, and the bus releases it";
        }

        return in_array($send['path'], $expectation['builders'], true)
            ? null
            : "{$line}: only ".implode(', ', $expectation['builders']).' send it';
    }

    /**
     * @param  Send  $send
     */
    private function lineOf(array $send): string
    {
        $event = $this->shortNameOf($send['event']);

        return "{$send['path']}:{$send['line']} {$send['site']} sends {$event} through {$send['call']}";
    }

    /**
     * @param  Expectation  $expectation
     */
    private function isMigratedFact(array $expectation): bool
    {
        return $expectation['migrated'] && $expectation['role'] === EventRole::RecordFact->name;
    }

    /**
     * @param  Expectation  $expectation
     * @param  list<Send>  $sends
     * @return list<string>
     */
    private function missingBuilders(array $expectation, array $sends): array
    {
        $own = array_filter($sends, fn (array $send) => $send['event'] === $expectation['event']);
        $short = $this->shortNameOf($expectation['event']);

        if ($this->isMigratedFact($expectation)) {
            $raisers = array_filter($own, fn (array $send) => $send['call'] === '->raise()');
            $owner = implode(' or ', $expectation['owners']);

            return $raisers === [] ? ["{$short}: its owner {$owner} raises it nowhere"] : [];
        }

        $sending = array_column($own, 'path');

        return array_values(array_map(
            fn (string $gone) => "{$short}: {$gone} is listed as its producer but sends it no longer; remove it",
            array_diff($expectation['builders'], $sending),
        ));
    }

    /**
     * A migrated fact's payload holds no model, container, closure or unit, and names a sample.
     *
     * @param  Expectation  $expectation
     * @return list<string>
     */
    private function payloadFaults(array $expectation): array
    {
        if (! $expectation['migrated']) {
            return [];
        }

        $short = $this->shortNameOf($expectation['event']);

        if (! $expectation['hasSample']) {
            return ["{$short}: a migrated fact names a sample, so its payload is checked"];
        }

        if (! ParsedFile::isLoadable($expectation['event'])) {
            return [];
        }

        $faults = [];

        foreach (ParsedFile::reflectionOf($expectation['event'])->properties() as $property) {
            $class = $this->classOf($property);

            if ($this->isUnserializable($class)) {
                $name = $property->name();
                $faults[] = "{$short}: its property \${$name} holds a {$class}, which a queued fact cannot carry";
            }
        }

        return $faults;
    }

    private function classOf(ReflectedProperty $property): string
    {
        return $property->type()
            ->filter(fn (DeclaredType $type) => $type->isNamed() && ! $type->isBuiltin())
            ->map(fn (DeclaredType $type) => $type->name())
            ->getOrElse('');
    }

    private function isUnserializable(string $class): bool
    {
        $holdsOne = array_any(self::UNSERIALIZABLE, fn (string $type) => ParsedFile::matchesType($class, $type));

        return $holdsOne || str_contains($class, 'EventUnit');
    }

    private function shortNameOf(string $class): string
    {
        return substr((string) strrchr('\\'.$class, '\\'), 1);
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('every event is sent only by its expected owners', ['tests/Fixtures/EventProducers'], ['tests/Fixtures/EventProducers/Handlers/FinishFixtureHandler.php:21 FinishFixtureHandler::handle sends FixtureFinished through ->dispatch(), a migrated fact: only FixtureTask::finish raises it, and the bus releases it', 'tests/Fixtures/EventProducers/Handlers/ReplyFixtureHandler.php:24 ReplyFixtureHandler::handle sends FixtureChanged through ->afterCommit(): only tests/Fixtures/EventProducers/Senders/Forwarder.php send it', 'tests/Fixtures/EventProducers/Models/FixtureTask.php:43 FixtureTask::announce sends FixtureChanged through ->dispatch(): only tests/Fixtures/EventProducers/Senders/Forwarder.php send it', 'tests/Fixtures/EventProducers/Senders/OtherSender.php:20 OtherSender::byFacadeAlias sends FixtureChanged through Event::dispatch(): only tests/Fixtures/EventProducers/Senders/Forwarder.php send it', 'tests/Fixtures/EventProducers/Senders/OtherSender.php:26 OtherSender::byVariable sends FixtureChanged through ->dispatch(): only tests/Fixtures/EventProducers/Senders/Forwarder.php send it', 'tests/Fixtures/EventProducers/Senders/OtherSender.php:31 OtherSender::byFactory sends FixtureChanged through ->dispatch(): only tests/Fixtures/EventProducers/Senders/Forwarder.php send it', 'tests/Fixtures/EventProducers/Senders/YieldingSender.php:31 YieldingSender::send sends FixtureChanged through ->afterCommit(): only tests/Fixtures/EventProducers/Senders/Forwarder.php send it', 'tests/Fixtures/EventProducers/Senders/YieldingSender.php:27 YieldingSender::send sends FixtureChanged through yield: only tests/Fixtures/EventProducers/Senders/Forwarder.php send it', 'tests/Fixtures/EventProducers/Senders/YieldingSender.php:29 YieldingSender::send sends FixtureChanged through yield from: only tests/Fixtures/EventProducers/Senders/Forwarder.php send it', 'FixtureHeld: its property $task holds a Tests\Fixtures\EventProducers\Models\FixtureTask, which a queued fact cannot carry']), new FixtureCase('the fixtures break the expected owners where they should', ['tests/Fixtures/EventProducers'], ['tests/Fixtures/EventProducers/Handlers/FinishFixtureHandler.php:21 FinishFixtureHandler::handle sends FixtureFinished through ->dispatch(), a migrated fact: only FixtureTask::finish raises it, and the bus releases it', 'tests/Fixtures/EventProducers/Handlers/ReplyFixtureHandler.php:24 ReplyFixtureHandler::handle sends FixtureChanged through ->afterCommit(): only tests/Fixtures/EventProducers/Senders/Forwarder.php send it', 'tests/Fixtures/EventProducers/Models/FixtureTask.php:43 FixtureTask::announce sends FixtureChanged through ->dispatch(): only tests/Fixtures/EventProducers/Senders/Forwarder.php send it', 'tests/Fixtures/EventProducers/Senders/OtherSender.php:20 OtherSender::byFacadeAlias sends FixtureChanged through Event::dispatch(): only tests/Fixtures/EventProducers/Senders/Forwarder.php send it', 'tests/Fixtures/EventProducers/Senders/OtherSender.php:26 OtherSender::byVariable sends FixtureChanged through ->dispatch(): only tests/Fixtures/EventProducers/Senders/Forwarder.php send it', 'tests/Fixtures/EventProducers/Senders/OtherSender.php:31 OtherSender::byFactory sends FixtureChanged through ->dispatch(): only tests/Fixtures/EventProducers/Senders/Forwarder.php send it', 'tests/Fixtures/EventProducers/Senders/YieldingSender.php:31 YieldingSender::send sends FixtureChanged through ->afterCommit(): only tests/Fixtures/EventProducers/Senders/Forwarder.php send it', 'tests/Fixtures/EventProducers/Senders/YieldingSender.php:27 YieldingSender::send sends FixtureChanged through yield: only tests/Fixtures/EventProducers/Senders/Forwarder.php send it', 'tests/Fixtures/EventProducers/Senders/YieldingSender.php:29 YieldingSender::send sends FixtureChanged through yield from: only tests/Fixtures/EventProducers/Senders/Forwarder.php send it', 'FixtureHeld: its property $task holds a Tests\Fixtures\EventProducers\Models\FixtureTask, which a queued fact cannot carry'])];
            }
        };
    }
}
