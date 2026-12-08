<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Access\Contracts\Policy;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandHandler;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\Resolver;
use App\Support\Resolver\ModelResolver;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Data;
use Tests\Architecture\Support\ModelQueryOwnershipScan;
use Tests\Architecture\Support\NamedTypeScan;
use Tests\Architecture\Support\QueryStartCheck;
use Tests\Fixtures\HandlerDependencies\FireReminderHandler;
use Tests\Fixtures\HandlerDependencies\ReminderFinder;
use Tests\Fixtures\HandlerDependencies\ReminderLookup;
use Tests\Fixtures\HandlerDependencies\ReminderSummary;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;
use Throwable;
use UnitEnum;

/**
 * A class a command handler uses is deterministic: given the same input it gives the same output, so it reads no
 * records, neither through a query nor through a model resolver; it works only from what the handler hands it, or acts
 * on the outside. Model changes outside handlers are ModelChangeCallersTest's (owner 65008; .ai/guidelines/handler-dependencies.md). It fails on every place.
 */
#[TimeLimit(seconds: 45, reason: 'It parses every PHP file of the app and the domains.')]
final class HandlerDependenciesTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/HandlerDependencies';

    /**
     * The types a handler uses that are not judged: records and their resolvers, commands, policies, value classes,
     * enums and refusals.
     */
    private const array UNJUDGED = [
        Model::class,
        Resolver::class,
        Command::class,
        Policy::class,
        Data::class,
        UnitEnum::class,
        Throwable::class,
        CommandHandler::class,
    ];

    /**
     * The namespaces of the journal's code and of this test's fixture; a framework class is not judged.
     */
    private const array JOURNAL_NAMESPACES = ['App\\', 'Domain\\', 'Tests\\Fixtures\\HandlerDependencies\\'];

    public function test_a_class_that_queries_or_names_a_resolver_is_found_and_a_checker_a_calculator_and_the_outside_are_not(): void
    {
        $found = self::findingsIn([base_path(self::FIXTURES)]);

        $this->assertSame([
            self::findingOf(FireReminderHandler::class, ReminderFinder::class),
            self::findingOf(FireReminderHandler::class, ReminderLookup::class),
            self::findingOf(FireReminderHandler::class, ReminderSummary::class),
        ], $found);
    }

    public function test_no_class_a_handler_uses_reads_records(): void
    {
        $this->assertNoResults(self::findingsIn([app_path(), ...DomainFileReader::domainCode()]));
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function findingsIn(array $folders): array
    {
        $uses = self::typesUsedByClass($folders);
        $readers = self::readersAmong($uses, self::queryingClassesIn($folders));
        $findings = [];

        foreach (array_filter($uses, self::isHandler(...), ARRAY_FILTER_USE_KEY) as $handler => $types) {
            foreach (array_unique($types) as $type) {
                if (isset($readers[$type]) && ! self::isUnjudged($type)) {
                    $findings[] = self::findingOf($handler, $type);
                }
            }
        }

        $unique = array_values(array_unique($findings));
        sort($unique);

        return $unique;
    }

    /**
     * @param  list<string>  $folders
     * @return array<string, list<string>>
     */
    private static function typesUsedByClass(array $folders): array
    {
        $used = [];

        foreach (ScanCache::findingsInFolders(new NamedTypeScan(), $folders) as $uses) {
            foreach ($uses as $use) {
                $used[$use['class']][] = $use['type'];
            }
        }

        return $used;
    }

    /**
     * @param  list<string>  $folders
     * @return array<string, true>
     */
    private static function queryingClassesIn(array $folders): array
    {
        $classes = [];

        foreach (ScanCache::findingsInFolders(new ModelQueryOwnershipScan(), $folders) as $starts) {
            foreach ($starts as $start) {
                if (QueryStartCheck::signatureOf($start) !== null) {
                    $classes[explode('::', $start['location'])[0]] = true;
                }
            }
        }

        return $classes;
    }

    /**
     * The classes that start a model query or name a model resolver.
     *
     * @param  array<string, list<string>>  $uses
     * @param  array<string, true>  $queriers
     * @return array<string, true>
     */
    private static function readersAmong(array $uses, array $queriers): array
    {
        $readers = $queriers;

        foreach ($uses as $class => $types) {
            if (array_any($types, self::isModelResolver(...))) {
                $readers[$class] = true;
            }
        }

        return self::withUsersOfReaders($readers, $uses);
    }

    /**
     * The readers and every class that reaches one through a class it uses, followed until no class is added.
     *
     * @param  array<string, true>  $readers
     * @param  array<string, list<string>>  $uses
     * @return array<string, true>
     */
    private static function withUsersOfReaders(array $readers, array $uses): array
    {
        do {
            $added = false;

            foreach ($uses as $class => $types) {
                if (! isset($readers[$class]) && self::usesReader($types, $readers)) {
                    $readers[$class] = true;
                    $added = true;
                }
            }
        } while ($added);

        return $readers;
    }

    /**
     * @param  list<string>  $types
     * @param  array<string, true>  $readers
     */
    private static function usesReader(array $types, array $readers): bool
    {
        foreach ($types as $type) {
            if (isset($readers[$type]) && ! self::isUnjudged($type)) {
                return true;
            }
        }

        return false;
    }

    private static function isHandler(string $class): bool
    {
        return Reflector::exists($class) && Reflector::extendsType($class, CommandHandler::class);
    }

    /**
     * Whether the type is the resolver of one model, never the base all of them share.
     */
    private static function isModelResolver(string $type): bool
    {
        return $type !== ModelResolver::class && Reflector::extendsType($type, ModelResolver::class);
    }

    /**
     * Whether the type is one a handler may use whatever it does: a framework class, a value class or an unjudged type.
     */
    private static function isUnjudged(string $type): bool
    {
        $inJournal = array_any(self::JOURNAL_NAMESPACES, static fn (string $prefix) => str_starts_with($type, $prefix));

        return ! $inJournal
            || str_contains($type, '\\Dtos\\')
            || array_any(self::UNJUDGED, static fn (string $unjudged) => Reflector::extendsType($type, $unjudged));
    }

    private static function findingOf(string $handler, string $type): string
    {
        return "{$handler} uses {$type}, which reads records";
    }
}
