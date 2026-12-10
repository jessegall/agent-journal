<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use App\Bus\Contracts\CommandHandler;
use App\Support\Reflection\Reflector;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\HandlerNullScan;
use Tests\Fixtures\HandlerNull\NullGeneratorHandler;
use Tests\Fixtures\HandlerNull\NullReturningHandler;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A handler answers a value, an option or nothing, never null: no return null in its handle, and no Generator whose
 * answer is null. It fails on every place it finds.
 */
#[TimeLimit(seconds: 45, reason: 'It parses every PHP file of the app and the domains.')]
final class HandlerNullResultTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/HandlerNull';

    public function test_a_null_return_and_a_null_generator_are_found_and_a_void_one_is_not(): void
    {
        $this->assertSame([
            NullGeneratorHandler::class,
            NullReturningHandler::class,
        ], self::handlersIn([base_path(self::FIXTURES)]));
    }

    public function test_no_handler_returns_null(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $this->assertNoResults(self::handlersIn($folders));
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function handlersIn(array $folders): array
    {
        $found = [];

        foreach (ArchitectureTester::findingsInFolders(HandlerNullScan::class, $folders) as $findings) {
            foreach ($findings as $finding) {
                if (Reflector::extendsType($finding['class'], CommandHandler::class)) {
                    $found[] = $finding['class'];
                }
            }
        }

        sort($found);

        return $found;
    }
}
