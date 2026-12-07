<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Bus\Contracts\CommandHandler;
use App\Support\Reflection\Reflector;
use Tests\Architecture\Support\HandlerNullScan;
use Tests\Fixtures\HandlerNull\NullGeneratorHandler;
use Tests\Fixtures\HandlerNull\NullReturningHandler;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A handler answers a value, an option or nothing, never null: no return null in its handle, and no Generator whose
 * answer is null. The handlers not yet moved are listed in a baseline that only shrinks.
 */
#[TimeLimit(seconds: 45, reason: 'It parses every PHP file of the app and the domains.')]
final class HandlerNullResultTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/HandlerNull';

    private const string BASELINE = 'tests/Architecture/Support/handler-null-baseline.json';

    public function test_a_null_return_and_a_null_generator_are_found_and_a_void_one_is_not(): void
    {
        $this->assertSame([
            NullGeneratorHandler::class,
            NullReturningHandler::class,
        ], self::handlersIn([base_path(self::FIXTURES)]));
    }

    public function test_only_the_handlers_in_the_baseline_return_null(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $this->assertSame(self::baselineAt(self::BASELINE), self::handlersIn($folders));
    }

    public function test_the_baseline_only_shrinks(): void
    {
        $this->assertBaselineOnlyShrinks(self::BASELINE, 'A handler was added to the baseline: answer nothing or an option.');
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function handlersIn(array $folders): array
    {
        $found = [];

        foreach (ScanCache::findingsInFolders(new HandlerNullScan(), $folders) as $findings) {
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
