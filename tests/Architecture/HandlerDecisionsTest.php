<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Access\Contracts\Policy;
use App\Bus\Contracts\Command;
use App\Bus\Contracts\CommandHandler;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\Resolver;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Data;
use Tests\Architecture\Support\HandlerCallScan;
use Tests\Fixtures\HandlerDecisions\ArchiveNoteHandler;
use Tests\Fixtures\HandlerDecisions\NoteArchiveGuard;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;
use Throwable;
use UnitEnum;

/**
 * A command handler makes every decision itself: it never hands a model, or a value read from one, to a class it uses
 * and decides with the answer (owner 64939, 64952; .ai/guidelines/handler-decisions.md). It fails on every place.
 */
#[TimeLimit(seconds: 45, reason: 'It parses every PHP file of the app and the domains.')]
final class HandlerDecisionsTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/HandlerDecisions';

    /**
     * The types a handler may ask: records, resolvers, commands, policies, value classes, enums and refusals.
     */
    private const array ASKABLE = [
        Model::class,
        Resolver::class,
        Command::class,
        Policy::class,
        Data::class,
        UnitEnum::class,
        Throwable::class,
    ];

    /**
     * The namespaces of the journal's own code and of this test's fixture; a framework class is not judged.
     */
    private const array JOURNAL_NAMESPACES = ['App\\', 'Domain\\', 'Tests\\Fixtures\\HandlerDecisions\\'];

    public function test_a_handler_asking_a_guard_is_found_and_the_outside_and_the_model_are_not(): void
    {
        $found = self::findingsIn([base_path(self::FIXTURES)]);

        $this->assertSame([self::findingOf(ArchiveNoteHandler::class, NoteArchiveGuard::class, 'canArchive')], $found);
    }

    public function test_no_handler_hands_a_decision_to_another_class(): void
    {
        $this->assertNoResults(self::findingsIn([app_path(), ...DomainFileReader::domainCode()]));
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function findingsIn(array $folders): array
    {
        $findings = [];

        foreach (ScanCache::findingsInFolders(new HandlerCallScan(), $folders) as $calls) {
            foreach ($calls as $call) {
                if (self::isHandedDecision($call['class'], $call['type'], $call['method'])) {
                    $findings[] = self::findingOf($call['class'], $call['type'], $call['method']);
                }
            }
        }

        $unique = array_values(array_unique($findings));
        sort($unique);

        return $unique;
    }

    private static function isHandedDecision(string $class, string $type, string $method): bool
    {
        return self::isHandler($class) && Reflector::exists($type) && ! self::isAskable($type);
    }

    private static function isHandler(string $class): bool
    {
        return Reflector::exists($class) && Reflector::extendsType($class, CommandHandler::class);
    }

    /**
     * Whether the type is one a handler may ask: a framework class, a value class or one of the askable types.
     */
    private static function isAskable(string $type): bool
    {
        $isJournalCode = array_any(self::JOURNAL_NAMESPACES, static fn (string $namespace) => str_starts_with($type, $namespace));

        return ! $isJournalCode
            || str_contains($type, '\\Dtos\\')
            || array_any(self::ASKABLE, static fn (string $askable) => Reflector::extendsType($type, $askable));
    }

    private static function findingOf(string $handler, string $type, string $method): string
    {
        return "{$handler} hands a model to {$type}::{$method}() and decides with its answer";
    }
}
