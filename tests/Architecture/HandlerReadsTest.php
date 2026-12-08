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
use Tests\Architecture\Support\ModelQueryOwnershipScan;
use Tests\Architecture\Support\NamedTypeScan;
use Tests\Architecture\Support\QueryStartCheck;
use Tests\Fixtures\HandlerReads\ArchiveNoteHandler;
use Tests\Fixtures\HandlerReads\NoteResolver;
use Tests\Fixtures\HandlerReads\NoteTitleQuery;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A command handler reads records only through its resolvers and starts no model query; a class a handler uses names
 * no resolver and starts no query; only a handler or its policy names a model resolver (owner 64892, 64895, 64918).
 */
#[TimeLimit(seconds: 45, reason: 'It parses every PHP file of the app and the domains.')]
final class HandlerReadsTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/HandlerReads';

    /**
     * The types a handler uses that are not judged: the records, their resolvers, commands, policies and handlers.
     */
    private const array UNJUDGED = [
        Model::class,
        Resolver::class,
        Command::class,
        Policy::class,
        CommandHandler::class,
    ];

    public function test_a_handler_query_and_a_class_it_uses_that_reads_are_found_and_a_validator_is_not(): void
    {
        $found = self::findingsIn([base_path(self::FIXTURES)]);

        $this->assertCount(2, $found);
        $this->assertSame(self::useFindingOf(ArchiveNoteHandler::class, NoteTitleQuery::class), $found[0]);
        $this->assertStringStartsWith(ArchiveNoteHandler::class.'::handle', $found[1]);
    }

    public function test_a_class_beside_the_handlers_that_names_a_resolver_is_found(): void
    {
        $found = self::resolverNamersIn([base_path(self::FIXTURES)]);

        $this->assertSame([self::namingFindingOf(NoteTitleQuery::class, NoteResolver::class)], $found);
    }

    public function test_only_handlers_name_a_model_resolver(): void
    {
        $this->assertNoResults(self::resolverNamersIn([app_path(), ...DomainFileReader::domainCode()]));
    }

    public function test_no_handler_reads_outside_its_resolvers(): void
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
        $starts = self::queryStartsByClass($folders);
        $readers = self::readersAmong($uses, $starts);
        $findings = [];

        foreach (array_filter($starts, self::isHandler(...), ARRAY_FILTER_USE_KEY) as $queries) {
            array_push($findings, ...$queries);
        }

        foreach (array_filter($uses, self::isHandler(...), ARRAY_FILTER_USE_KEY) as $handler => $types) {
            foreach (array_unique($types) as $type) {
                if (isset($readers[$type]) && ! self::isUnjudged($type)) {
                    $findings[] = self::useFindingOf($handler, $type);
                }
            }
        }

        sort($findings);

        return $findings;
    }

    /**
     * Every class that names a model resolver but does not read as part of a command.
     *
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function resolverNamersIn(array $folders): array
    {
        $findings = [];

        foreach (self::typesUsedByClass($folders) as $class => $types) {
            if (self::readsWithItsCommand($class)) {
                continue;
            }

            foreach (array_unique(array_filter($types, self::isResolver(...))) as $resolver) {
                $findings[] = self::namingFindingOf($class, $resolver);
            }
        }

        sort($findings);

        return $findings;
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
     * @return array<string, list<string>>
     */
    private static function queryStartsByClass(array $folders): array
    {
        $found = [];

        foreach (ScanCache::findingsInFolders(new ModelQueryOwnershipScan(), $folders) as $starts) {
            foreach ($starts as $start) {
                $signature = QueryStartCheck::signatureOf($start);

                if ($signature !== null) {
                    $found[explode('::', $start['location'])[0]][] = $signature;
                }
            }
        }

        return $found;
    }

    /**
     * The classes that name a resolver or start a model query.
     *
     * @param  array<string, list<string>>  $uses
     * @param  array<string, list<string>>  $starts
     * @return array<string, true>
     */
    private static function readersAmong(array $uses, array $starts): array
    {
        $readers = array_fill_keys(array_keys($starts), true);

        foreach ($uses as $class => $types) {
            if (array_any($types, self::isResolver(...))) {
                $readers[$class] = true;
            }
        }

        return $readers;
    }

    private static function isHandler(string $class): bool
    {
        return Reflector::exists($class) && Reflector::extendsType($class, CommandHandler::class);
    }

    /**
     * Whether the type is the resolver of one model, never the base all of them share.
     */
    private static function isResolver(string $type): bool
    {
        return $type !== ModelResolver::class && Reflector::extendsType($type, ModelResolver::class);
    }

    /**
     * Whether the class reads as part of a command: a handler, a policy its command's #[Authorize] runs, or a resolver.
     */
    private static function readsWithItsCommand(string $class): bool
    {
        $readers = [CommandHandler::class, Policy::class, Resolver::class];

        return Reflector::exists($class)
            && array_any($readers, static fn (string $reader) => Reflector::extendsType($class, $reader));
    }

    private static function isUnjudged(string $type): bool
    {
        return array_any(self::UNJUDGED, static fn (string $unjudged) => Reflector::extendsType($type, $unjudged));
    }

    private static function namingFindingOf(string $class, string $resolver): string
    {
        return "{$class} names {$resolver}";
    }

    private static function useFindingOf(string $handler, string $type): string
    {
        return "{$handler} uses {$type}, which reads records";
    }
}
