<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\States\Contracts\Events\Event;
use App\Support\Reflection\DeclaredType;
use App\Support\Reflection\Reflector;
use Closure;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Eloquent\Model;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Support\ScanCache\DomainFileReader;

/**
 * Every place the code sends an event, with the event's class resolved, against each event's expected builders: a
 * migrated row fact is raised only by its owning model method and every other event from the files its area lists. A
 * fact two transitions establish names both.
 *
 * @phpstan-type Expectation array{
 *     role: EventRole, builders: list<string>, owner?: string|list<string>, migrated?: bool, returnedBy?: list<string>,
 *     sample?: Closure(): object
 * }
 */
final readonly class EventOwnerScan
{
    public const string EXPECTED_LISTS = 'tests/Architecture/EventOwners';

    /**
     * The kinds of property a migrated fact may not hold, since it is released after the command ends.
     */
    private const array UNSERIALIZABLE = [Model::class, Container::class, Closure::class];

    /**
     * @param  list<EventOwner>  $builders
     * @param  array<string, list<string>>  $reach  the handlers that reach each file, by path
     */
    private function __construct(private array $builders, private array $reach) {}

    /**
     * The builders of app and every domain's code, each labelled with the command handlers that reach its file.
     *
     * @param  array<class-string, Expectation>  $expected
     * @param  array<string, list<string>>  $reach
     */
    public static function across(string $projectRoot, array $expected, array $reach = []): self
    {
        return self::in($projectRoot, ["{$projectRoot}/app", ...DomainFileReader::domainCode()], $expected, $reach);
    }

    /**
     * @param  list<string>  $folders
     * @param  array<class-string, Expectation>  $expected
     * @param  array<string, list<string>>  $reach
     */
    public static function in(string $projectRoot, array $folders, array $expected, array $reach = []): self
    {
        $returned = [];

        foreach ($expected as $event => $expectation) {
            foreach ($expectation['returnedBy'] ?? [] as $method) {
                $returned[$method] = $event;
            }
        }

        $builders = [];

        foreach (ArchitectureTester::findings(EventCallScan::class, DomainFileReader::in($folders)) as $call) {
            $event = self::eventOf($call, $returned);

            if (! $call->raises || $event === null) {
                continue;
            }

            $path = substr($call->file, strlen($projectRoot) + 1);
            $builders[] = new EventOwner($path, $call->line, $call->site, $call->call, $event);
        }

        return new self($builders, $reach);
    }

    /**
     * The expected builders of every event, read from each area's list.
     *
     * @return array<class-string, Expectation>
     */
    public static function expected(string $projectRoot): array
    {
        $expected = [];

        foreach (DomainFileReader::pathsMatching("{$projectRoot}/".self::EXPECTED_LISTS.'/*.php') as $list) {
            /** @var array<class-string, Expectation> $events */
            $events = require $list;
            $expected = [...$expected, ...$events];
        }

        return $expected;
    }

    /**
     * @return list<EventOwner>
     */
    public function builders(): array
    {
        return $this->builders;
    }

    /**
     * What breaks the expected builders: a producer of an event no list names, a send of a migrated fact from
     * anywhere but its owning model method or the bus publisher, a producer the list does not name, a listed
     * producer that sends nothing, and a migrated fact whose payload cannot be queued.
     *
     * @param  array<class-string, Expectation>  $expected
     * @return list<string>
     */
    public function violations(array $expected, string $busPublisher): array
    {
        $violations = [];

        foreach ($this->builders as $builder) {
            $violation = self::violationOf($builder, $expected[$builder->event] ?? null, $busPublisher);

            if ($violation !== null) {
                $violations[] = $violation.$this->reachOf($builder);
            }
        }

        foreach ($expected as $event => $expectation) {
            $missingBuilders = $this->missingBuilders($event, $expectation);
            $payloadFaults = self::payloadFaults($event, $expectation);
            array_push(
                $violations,
                ...$missingBuilders,
                ...$payloadFaults,
            );
        }

        return $violations;
    }

    /**
     * @param  array<string, string>  $returned  each method that returns an event, with its event
     */
    private static function eventOf(EventCall $call, array $returned): string|null
    {
        $class = $call->eventClass;

        if ($class !== null && Reflector::factory()->isSubclassOf($class, Event::class)) {
            return $class;
        }

        return $call->eventMethod === null ? null : $returned[$call->eventMethod] ?? null;
    }

    /**
     * @param  Expectation|null  $expectation
     */
    private static function violationOf(
        EventOwner $builder,
        array|null $expectation,
        string $busPublisher,
    ): string|null {
        if ($expectation === null) {
            return "{$builder->line()}: no list of ".self::EXPECTED_LISTS.' names this event';
        }

        $isMigratedFact = ($expectation['migrated'] ?? false) && $expectation['role']->isRecordFact();
        $owners = (array) ($expectation['owner'] ?? []);
        $owner = implode(' or ', $owners);

        if ($isMigratedFact) {
            $isOwner = $builder->isRaise() && in_array($builder->site, $owners, true);

            return $isOwner || $builder->path === $busPublisher
                ? null
                : "{$builder->line()}, a migrated fact: only {$owner} raises it, and the bus releases it";
        }

        return in_array($builder->path, $expectation['builders'], true)
            ? null
            : "{$builder->line()}: only ".implode(', ', $expectation['builders']).' send it';
    }

    /**
     * @param  Expectation  $expectation
     * @return list<string>
     */
    private function missingBuilders(string $event, array $expectation): array
    {
        $builders = array_filter($this->builders, fn (EventOwner $builder) => $builder->event === $event);
        $sending = array_map(
            fn (EventOwner $builder) => $builder->path,
            $builders,
        );
        $short = ModelWriteScan::shortName($event);

        if (($expectation['migrated'] ?? false) && $expectation['role']->isRecordFact()) {
            $raisers = array_filter(
                $this->builders,
                fn (EventOwner $builder) => $builder->event === $event && $builder->isRaise(),
            );

            $owner = implode(' or ', (array) ($expectation['owner'] ?? []));

            return $raisers === [] ? ["{$short}: its owner {$owner} raises it nowhere"] : [];
        }

        return array_values(array_map(
            fn (string $gone) => "{$short}: {$gone} is listed as its producer but sends it no longer; remove it",
            array_diff($expectation['builders'], $sending),
        ));
    }

    /**
     * A migrated fact's payload holds no model, container, closure or unit, and survives serialize and unserialize.
     *
     * @param  class-string  $event
     * @param  Expectation  $expectation
     * @return list<string>
     */
    private static function payloadFaults(string $event, array $expectation): array
    {
        if (! ($expectation['migrated'] ?? false)) {
            return [];
        }

        $short = ModelWriteScan::shortName($event);
        $sample = $expectation['sample'] ?? null;

        if ($sample === null) {
            return ["{$short}: a migrated fact names a sample, so its payload is checked"];
        }

        $faults = [];

        foreach (Reflector::of($event)->properties() as $property) {
            $class = $property->type()
                ->filter(fn (DeclaredType $type) => $type->isNamed() && ! $type->isBuiltin())
                ->map(fn (DeclaredType $type) => $type->name())
                ->getOrElse('');
            $holds = array_filter(
                self::UNSERIALIZABLE,
                fn (string $type) => Reflector::factory()->is($class, $type),
            );

            if ($holds !== [] || str_contains($class, 'EventUnit')) {
                $name = $property->name();
                $faults[] = "{$short}: its property \${$name} holds a {$class}, which a queued fact cannot carry";
            }
        }

        $instance = $sample();

        if ($faults === [] && unserialize(serialize($instance)) != $instance) {
            $faults[] = "{$short}: its payload differs after serialize and unserialize";
        }

        return $faults;
    }

    private function reachOf(EventOwner $builder): string
    {
        $handlers = array_diff($this->reach[$builder->path] ?? [], [$builder->site]);

        return $handlers === [] ? '' : ' (reached from '.implode(', ', $handlers).')';
    }
}
