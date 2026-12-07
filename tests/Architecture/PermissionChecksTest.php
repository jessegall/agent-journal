<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Access\Contracts\Authorizer;
use App\Access\Contracts\AuthorizerProvider;
use App\Access\Contracts\CurrentAuthorizer;
use App\Access\Contracts\Policy;
use App\Access\Contracts\TargetAuthorizer;
use App\Bus\Contracts\CommandMiddleware;
use App\Support\Reflection\Reflector;
use Tests\Architecture\Support\PermissionCheckScan;
use Tests\Fixtures\PermissionChecks\AccessAskingHandler;
use Tests\Fixtures\PermissionChecks\CallerAssertingHandler;
use Tests\Fixtures\PermissionChecks\CallerRefusingHandler;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Whether the caller may act is decided by a policy through #[Authorize], never by hand: an access or permission enum
 * asked, an if on the caller that refuses or returns, or an assert given the caller is found outside the policies,
 * authorizers and bus middleware. The places not yet moved are listed in a baseline that only shrinks.
 */
#[TimeLimit(seconds: 45, reason: 'It parses every PHP file of the app and the domains.')]
final class PermissionChecksTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/PermissionChecks';

    private const string BASELINE = 'tests/Architecture/Support/permission-check-baseline.json';

    private const array AUTHORIZATION_CONTRACTS = [
        Policy::class,
        Authorizer::class,
        AuthorizerProvider::class,
        CurrentAuthorizer::class,
        TargetAuthorizer::class,
        CommandMiddleware::class,
    ];

    public function test_each_shape_of_a_hand_written_check_is_found_and_a_policy_is_not(): void
    {
        $found = self::checksIn([base_path(self::FIXTURES)]);

        $this->assertSame([
            self::entryOf(AccessAskingHandler::class, PermissionCheckScan::ACCESS_CHECKED),
            self::entryOf(CallerAssertingHandler::class, PermissionCheckScan::CALLER_ASSERTED),
            self::entryOf(CallerAssertingHandler::class, PermissionCheckScan::CALLER_REFUSED),
            self::entryOf(CallerRefusingHandler::class, PermissionCheckScan::CALLER_REFUSED),
            self::entryOf(CallerRefusingHandler::class, PermissionCheckScan::CALLER_REFUSED),
        ], $found);
    }

    public function test_only_the_checks_in_the_baseline_are_written_by_hand(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $this->assertSame(self::baselineAt(self::BASELINE), self::checksIn($folders));
    }

    public function test_the_baseline_only_shrinks(): void
    {
        $this->assertBaselineOnlyShrinks(self::BASELINE, 'A permission check was added to the baseline: declare it as a policy.');
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private static function checksIn(array $folders): array
    {
        $found = [];

        foreach (ScanCache::findingsInFolders(new PermissionCheckScan(), $folders) as $findings) {
            foreach ($findings as $finding) {
                if (! self::isAuthorizationClass($finding['class'])) {
                    $found[] = self::entryOf($finding['class'], $finding['shape']);
                }
            }
        }

        sort($found);

        return $found;
    }

    /**
     * How a found check is listed: its class and its shape.
     */
    private static function entryOf(string $class, string $shape): string
    {
        return "{$class}: {$shape}";
    }

    private static function isAuthorizationClass(string $class): bool
    {
        return array_any(self::AUTHORIZATION_CONTRACTS, static fn (string $contract) => Reflector::extendsType($class, $contract));
    }
}
