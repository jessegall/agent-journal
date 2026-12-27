<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\AgentImageLockReader;
use App\Drivers\Contracts\LockedFileSource;
use App\Drivers\DriverUpdater;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\DriverReleaseLog;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DriverUpdater::class)]
final class DriverUpdaterTest extends EngineTestCase
{
    private const string NEWEST = '99.1.0';

    private SeenDocker $docker;

    /**
     * The version the registry has as the latest one.
     */
    private string $latest = self::NEWEST;

    public function test_a_new_release_waits_before_agents_run_on_it(): void
    {
        $shipped = $this->versionInUse('claude');

        $this->update();
        $this->travel(11)->hours();
        $this->update();

        $this->assertSame($shipped, $this->versionInUse('claude'));
        $this->assertSame([], $this->docker->builtImages);
    }

    #[DataProvider('drivers')]
    public function test_a_release_that_stayed_is_built_and_used(string $driver): void
    {
        $this->waitForNewest();

        $this->assertSame(self::NEWEST, $this->versionInUse($driver));
        $this->assertCount(2, $this->docker->builtImages);

        $this->update();

        $this->assertCount(2, $this->docker->builtImages);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function drivers(): array
    {
        return ['Claude Code' => ['claude'], 'Codex' => ['codex']];
    }

    public function test_a_release_that_was_taken_back_is_never_used(): void
    {
        $shipped = $this->versionInUse('codex');

        $this->update();
        $this->latest = $shipped;
        $this->travel(13)->hours();
        $this->update();

        $this->assertSame($shipped, $this->versionInUse('codex'));
    }

    public function test_a_release_that_does_not_run_is_left_out_and_not_tried_again(): void
    {
        $shipped = $this->versionInUse('claude');
        $this->docker->exitCode = 1;

        $this->waitForNewest();
        $this->travel(1)->days();
        $this->update();

        $this->assertSame($shipped, $this->versionInUse('claude'));
        $this->assertCount(2, $this->docker->builtImages);
    }

    public function test_a_later_release_takes_the_place_of_the_one_in_use(): void
    {
        $this->waitForNewest();

        $this->latest = '99.2.0';
        $this->docker->output = '99.2.0';

        $this->waitForNewest();

        $this->assertSame('99.2.0', $this->versionInUse('claude'));
    }

    public function test_a_user_goes_back_to_the_releases_that_ship_with_the_journal(): void
    {
        $shipped = $this->versionInUse('claude');

        $this->waitForNewest();
        $this->actor();
        $this->dispatch(new UpdateSettingCommand(DriverReleaseLog::SWITCH, false));

        $this->assertSame($shipped, $this->versionInUse('claude'));

        $sent = Http::recorded()->count();
        $this->update();

        Http::assertSentCount($sent);
    }

    public function test_a_registry_that_does_not_answer_changes_nothing(): void
    {
        $shipped = $this->versionInUse('claude');

        $this->latest = 'missing';
        $this->update();

        $this->assertSame($shipped, $this->versionInUse('claude'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->docker = new SeenDocker();
        $this->docker->output = self::NEWEST;

        $this->app->instance(DockerService::class, $this->docker);
        $this->app->instance(LockedFileSource::class, new SeenFileSource());

        Http::fake(['registry.npmjs.org/*' => $this->responseOfRegistry(...)]);
    }

    /**
     * Finds the newest release, and looks again once it waited long enough.
     */
    private function waitForNewest(): void
    {
        $this->update();
        $this->travel(13)->hours();
        $this->update();
    }

    private function update(): void
    {
        $this->app->make(DriverUpdater::class)->update();
    }

    private function versionInUse(string $driver): string
    {
        $provider = $this->app->make(AccountProviderRegistry::class)->of($driver);

        return $this->app->make(AgentImageLockReader::class)->lockOf($provider)->version;
    }

    /**
     * What the registry gives for a package: its latest version, or the one asked for.
     */
    private function responseOfRegistry(Request $request): mixed
    {
        preg_match('~npmjs\.org/(@[^/]+/[^/]+)/(.+)$~', urldecode($request->url()), $matched);
        [, $package, $version] = $matched;

        if ($version === 'latest') {
            $version = $this->latest;
        }

        if ($version === 'missing') {
            return Http::response(status: 503);
        }

        return Http::response(self::describe($package, $version));
    }

    /**
     * @return array<string, mixed>
     */
    private static function describe(string $package, string $version): array
    {
        return [
            'name' => $package,
            'version' => $version,
            'license' => 'MIT',
            'optionalDependencies' => ["{$package}-linux-x64" => $version],
            'dist' => [
                'tarball' => "https://registry.npmjs.org/{$package}/-/driver-{$version}.tgz",
                'integrity' => 'sha512-'.base64_encode(hash('sha512', $package.$version, true)),
            ],
        ];
    }
}
