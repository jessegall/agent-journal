<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Access\Contracts\Authorizer;
use App\Access\Contracts\AuthorizerProvider;
use App\Access\Contracts\CurrentAuthorizer;
use App\Access\Contracts\Policy;
use App\Access\Contracts\TargetAuthorizer;
use App\Bus\Contracts\CommandMiddleware;
use App\Support\Eloquent\Contracts\RootModel;
use App\Support\Reflection\Reflector;
use Tests\Architecture\Support\PermissionCheckScan;
use Tests\Fixtures\PermissionChecks\AccessAskingHandler;
use Tests\Fixtures\PermissionChecks\CallerAssertingHandler;
use Tests\Fixtures\PermissionChecks\CallerRefusingHandler;
use Tests\Fixtures\PermissionChecks\InboxAdmission;
use Tests\Fixtures\PermissionChecks\InboxMemberPolicy;
use Tests\Fixtures\PermissionChecks\MemberPolicy;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Whether the caller may act is decided by a policy through #[Authorize], never by hand: an access or permission enum
 * asked, an if on the caller that refuses or returns, or an assert given the caller is found outside the policies,
 * authorizers and bus middleware. It fails on every place it finds.
 */
#[TimeLimit(seconds: 45, reason: 'It parses every PHP file of the app and the domains.')]
final class PermissionChecksTest extends TestCase
{
    private const string FIXTURES = 'tests/Fixtures/PermissionChecks';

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
            self::entryOf(InboxAdmission::class, PermissionCheckScan::PERMISSION_ANSWERED),
        ], $found);
    }

    public function test_no_permission_check_is_written_by_hand(): void
    {
        $folders = [app_path(), ...DomainFileReader::domainCode()];

        $this->assertNoResults(self::checksIn($folders));
    }

    public function test_a_policy_on_a_child_model_is_found_and_one_on_a_root_is_not(): void
    {
        $this->assertSame([InboxMemberPolicy::class], self::childPoliciesAmong([MemberPolicy::class, InboxMemberPolicy::class]));
    }

    public function test_every_policy_guards_a_root_model(): void
    {
        $this->assertNoResults(self::childPoliciesAmong(self::projectPolicies()));
    }

    /**
     * The policies among these whose model is not a root: only a root has a policy, and it covers its children.
     *
     * @param  list<class-string>  $policies
     * @return list<string>
     */
    private static function childPoliciesAmong(array $policies): array
    {
        return array_values(array_filter($policies, self::guardsChild(...)));
    }

    /**
     * @param  class-string  $policy
     */
    private static function guardsChild(string $policy): bool
    {
        return ! Reflector::extendsType($policy::model(), RootModel::class);
    }

    /**
     * Every policy class in a Policies folder of the app or a domain.
     *
     * @return list<class-string<Policy>>
     */
    private static function projectPolicies(): array
    {
        $files = [...glob(app_path('*/Policies/*.php')) ?: [], ...glob(base_path('domain/*/src/Policies/*.php')) ?: []];
        $policies = [];

        foreach (array_map(self::classOfFile(...), $files) as $class) {
            if (self::isPolicy($class)) {
                $policies[] = $class;
            }
        }

        return $policies;
    }

    private static function classOfFile(string $file): string
    {
        $relative = str_replace(base_path().'/', '', substr($file, 0, -4));
        $namespaced = preg_replace(['#^app/#', '#^domain/(\w+)/src/#'], ['App/', 'Domain/$1/'], $relative);

        return str_replace('/', '\\', (string) $namespaced);
    }

    /**
     * @phpstan-assert-if-true class-string<Policy> $class
     */
    private static function isPolicy(string $class): bool
    {
        return Reflector::exists($class) && Reflector::extendsType($class, Policy::class) && ! Reflector::of($class)->isAbstract();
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
