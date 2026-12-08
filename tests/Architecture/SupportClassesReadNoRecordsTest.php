<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Access\Contracts\Policy;
use App\Bus\Contracts\CommandHandler;
use App\Http\Pages\PageObject;
use App\States\StateParticipant;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\Resolver;
use App\Support\Resolver\ModelResolver;
use Illuminate\Auth\Access\Response;
use Illuminate\Console\Command;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;
use Laravel\Mcp\Server\Tool;
use ReflectionClass;
use ReflectionMethod;
use ReflectionNamedType;
use Tests\Architecture\Support\ModelQueryOwnershipScan;
use Tests\Architecture\Support\NamedTypeScan;
use Tests\Architecture\Support\QueryStartCheck;
use Tests\Fixtures\SupportClassesReadNoRecords\NoteResolver;
use Tests\Fixtures\SupportClassesReadNoRecords\NoteTitleQuery;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A class beside the models, resolvers and the classes that act names no resolver and starts no model query, unless
 * it is a leaf that hands back only a yes or no or a refusal, as a policy does. It fails on every place it finds.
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
        Policy::class,
    ];

    /**
     * The return types of a leaf's public methods: a yes or no, a policy's answer, nothing or a refusal.
     */
    private const array LEAF_ANSWERS = ['bool', 'void', 'never', Response::class];

    /**
     * The folders whose classes act, by the namespace part they sit in.
     */
    private const array ACTING_FOLDERS = ['\\Http\\Controllers\\', '\\Listeners\\', '\\Middleware\\'];

    public function test_a_query_that_reads_a_note_is_found_and_a_validator_or_a_leaf_is_not(): void
    {
        $found = self::findingsIn([base_path(self::FIXTURES)]);

        $this->assertSame([self::resolverFindingOf(NoteTitleQuery::class, NoteResolver::class)], $found);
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

        return ! self::isReader($class) && ! self::sitsInActingFolder($class) && ! self::isLeaf($class);
    }

    /**
     * Whether every public method of the class hands back only a yes or no, nothing or a refusal.
     *
     * @param  class-string  $class
     */
    private static function isLeaf(string $class): bool
    {
        $methods = new ReflectionClass($class)->getMethods(ReflectionMethod::IS_PUBLIC);
        $answers = array_filter($methods, static fn (ReflectionMethod $method) => ! $method->isConstructor());

        return $answers !== [] && array_all($answers, self::answersAsLeaf(...));
    }

    private static function answersAsLeaf(ReflectionMethod $method): bool
    {
        $type = $method->getReturnType();

        return $type instanceof ReflectionNamedType && in_array($type->getName(), self::LEAF_ANSWERS, true);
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
