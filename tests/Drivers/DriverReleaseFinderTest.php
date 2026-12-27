<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\DriverReleaseFinder;
use App\Drivers\Exceptions\DriverLockRefused;
use App\Engine\Drivers\Dto\DriverLock;
use Illuminate\Support\Facades\Http;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DriverReleaseFinder::class)]
final class DriverReleaseFinderTest extends EngineTestCase
{
    private const string FILES = 'https://registry.npmjs.org/@acme/driver/-';

    public function test_a_lock_names_every_file_of_the_release_with_its_digest(): void
    {
        $this->registryHas('@acme/driver', '2.0.0', [
            'bin' => ['driver' => 'bin/driver.js'],
            'optionalDependencies' => ['@acme/driver-linux-x64' => 'npm:@acme/driver@2.0.0-linux-x64'],
        ]);

        $this->registryHas('@acme/driver', '2.0.0-linux-x64', ['os' => ['linux'], 'cpu' => ['x64']]);

        $lock = $this->lockOfNewest();

        $this->assertSame('@acme/driver', $lock->package);
        $this->assertSame('2.0.0', $lock->version);
        $this->assertSame(['@acme/driver' => '2.0.0'], json_decode($lock->packageJson, true)['dependencies']);

        $packages = json_decode($lock->packageLock, true)['packages'];

        $this->assertSame(['driver' => 'bin/driver.js'], $packages['node_modules/@acme/driver']['bin']);

        $this->assertSame([
            'name' => '@acme/driver',
            'version' => '2.0.0-linux-x64',
            'resolved' => self::FILES.'/2.0.0-linux-x64.tgz',
            'integrity' => 'sha512-2.0.0-linux-x64',
            'os' => ['linux'],
            'cpu' => ['x64'],
            'optional' => true,
        ], $packages['node_modules/@acme/driver-linux-x64']);
    }

    public function test_a_release_that_puts_its_program_in_place_itself_says_so_in_its_lock(): void
    {
        $this->registryHas('@acme/driver', '2.0.0', [
            'scripts' => ['postinstall' => 'node install.cjs', 'prepare' => 'node build.cjs'],
            'optionalDependencies' => ['@acme/driver-linux-x64' => '2.0.1'],
        ]);

        $this->registryHas('@acme/driver-linux-x64', '2.0.1', ['scripts' => ['prepare' => 'node build.cjs']]);

        $packages = json_decode($this->lockOfNewest()->packageLock, true)['packages'];

        $this->assertTrue($packages['node_modules/@acme/driver']['hasInstallScript']);
        $this->assertArrayNotHasKey('hasInstallScript', $packages['node_modules/@acme/driver-linux-x64']);
    }

    public function test_a_release_that_installs_anything_else_gets_no_lock(): void
    {
        $this->registryHas('@acme/driver', '2.0.0', ['dependencies' => ['left-pad' => '^1.0.0']]);

        $this->expectException(DriverLockRefused::class);

        $this->lockOfNewest();
    }

    public function test_a_file_outside_the_registry_is_refused(): void
    {
        $this->registryHas('@acme/driver', '2.0.0', [
            'dist' => ['tarball' => 'https://files.example.com/driver.tgz', 'integrity' => 'sha512-abc'],
        ]);

        $this->expectException(DriverLockRefused::class);

        $this->lockOfNewest();
    }

    /**
     * The lock of the newest release of the driver.
     */
    private function lockOfNewest(): DriverLock
    {
        $finder = $this->app->make(DriverReleaseFinder::class);

        return $finder->lockOf($finder->newest('@acme/driver'), 'journal-acme');
    }

    /**
     * Has the registry describe the version of the package, the version 2.0.0 also as the latest.
     *
     * @param  string  $package
     * @param  string  $version
     * @param  array<string, mixed>  $fields
     */
    private function registryHas(string $package, string $version, array $fields): void
    {
        $description = [
            'name' => $package,
            'version' => $version,
            'dist' => ['tarball' => self::FILES."/{$version}.tgz", 'integrity' => "sha512-{$version}"],
            ...$fields,
        ];

        $address = "https://registry.npmjs.org/{$package}/";

        Http::fake([$address.$version => Http::response($description)]);

        if ($version === '2.0.0') {
            Http::fake([$address.'latest' => Http::response($description)]);
        }
    }
}
