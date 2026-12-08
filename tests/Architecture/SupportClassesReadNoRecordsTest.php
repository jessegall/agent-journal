<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Bus\Contracts\CommandHandler;
use App\Http\Pages\PageObject;
use App\States\StateParticipant;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\Resolver;
use App\Support\Resolver\ModelResolver;
use Illuminate\Console\Command;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;
use Laravel\Mcp\Server\Tool;
use Tests\Architecture\Support\ModelQueryOwnershipScan;
use Tests\Architecture\Support\NamedTypeScan;
use Tests\Architecture\Support\QueryStartCheck;
use Tests\Fixtures\SupportClassesReadNoRecords\NoteResolver;
use Tests\Fixtures\SupportClassesReadNoRecords\NoteTitleLookup;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A class beside the models, the resolvers and the classes that act reads no records: it is handed values or models
 * and gives back a value, a yes or no or a refusal (a validator, a client of the outside, a parser, a registry, a
 * lock). It names no resolver and starts no model query; a read is a model's own method or its caller's. The classes
 * that act are command handlers, states, MCP tools, pages, jobs, console commands, controllers, listeners,
 * middleware and providers; a service is judged by ServicesTouchNoRecordsTest. It fails on every place it finds.
 */
#[TimeLimit(seconds: 45, reason: 'It parses every PHP file of the app and the domains.')]
final class SupportClassesReadNoRecordsTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/SupportClassesReadNoRecords';

    /**
     * The types whose classes may read records.
     */
    private const array READERS = [
        Model::class,
        Resolver::class,
        CommandHandler::class,
        StateParticipant::class,
        Tool::class,
        PageObject::class,
        ShouldQueue::class,
        Command::class,
        ServiceProvider::class,
    ];

    /**
     * The folders whose classes act, by the namespace part they sit in.
     */
    private const array ACTING_FOLDERS = ['\\Http\\Controllers\\', '\\Listeners\\', '\\Middleware\\'];

    public function test_a_lookup_that_reads_a_note_is_found_and_a_validator_handed_one_is_not(): void
    {
        $found = self::findingsIn([base_path(self::FIXTURES)]);

        $this->assertSame([self::resolverFindingOf(NoteTitleLookup::class, NoteResolver::class)], $found);
    }

    public function test_no_support_class_reads_records(): void
    {
        $this->assertNoResults(self::findingsIn([app_path(), ...DomainFileReader::domainCode()]));
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function findingsIn(array $folders): array
    {
        $findings = [...self::resolverUses($folders), ...self::queryStarts($folders)];
        $unique = array_values(array_unique($findings));
        sort($unique);

        return $unique;
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function resolverUses(array $folders): array
    {
        $found = [];

        foreach (ScanCache::findingsInFolders(new NamedTypeScan(), $folders) as $uses) {
            foreach ($uses as $use) {
                if (self::isSupportClass($use['class']) && Reflector::extendsType($use['type'], ModelResolver::class)) {
                    $found[] = self::resolverFindingOf($use['class'], $use['type']);
                }
            }
        }

        return $found;
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function queryStarts(array $folders): array
    {
        $found = [];

        foreach (ScanCache::findingsInFolders(new ModelQueryOwnershipScan(), $folders) as $starts) {
            foreach ($starts as $start) {
                $signature = QueryStartCheck::signatureOf($start);
                $class = explode('::', $start['location'])[0];

                if ($signature !== null && self::isSupportClass($class)) {
                    $found[] = $signature;
                }
            }
        }

        return $found;
    }

    /**
     * Whether the class is neither one that may read records nor a service, which its own test judges.
     */
    private static function isSupportClass(string $class): bool
    {
        if ($class === '' || ! Reflector::exists($class) || str_ends_with($class, 'Service')) {
            return false;
        }

        return ! self::isReader($class) && ! self::sitsInActingFolder($class);
    }

    private static function isReader(string $class): bool
    {
        return array_any(self::READERS, static fn (string $reader) => Reflector::extendsType($class, $reader));
    }

    private static function sitsInActingFolder(string $class): bool
    {
        return array_any(self::ACTING_FOLDERS, static fn (string $folder) => str_contains($class, $folder));
    }

    private static function resolverFindingOf(string $class, string $resolver): string
    {
        $short = class_basename($resolver);

        return "{$class} reads through {$short}";
    }
}
