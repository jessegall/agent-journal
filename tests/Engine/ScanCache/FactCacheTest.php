<?php

declare(strict_types=1);

namespace Tests\Engine\ScanCache;

use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\RedisStore;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;
use Tests\Support\ScanCache\FactCache;
use Tests\Support\ScanCache\FileFingerprint;
use Tests\Support\ScanCache\ScanCache;

/**
 * Two checkouts that read the shared facts of one rule, each with its own version of a file.
 */
#[EngineTest(FactCache::class)]
final class FactCacheTest extends EngineTestCase
{
    /**
     * A scan no rule has, so the test never meets the facts of a real one.
     */
    private const string SCAN = 'fact-cache-test@1';

    private const string PATH = 'app/Greeting.php';

    public function test_each_version_of_a_file_keeps_its_own_facts(): void
    {
        $firstVersion = FileFingerprint::ofFileCode(self::PATH, 'first');
        $secondVersion = FileFingerprint::ofFileCode(self::PATH, 'second');

        FactCache::putMany([self::SCAN => [self::PATH => [$firstVersion, ['found in the first'], []]]]);
        FactCache::putMany([self::SCAN => [self::PATH => [$secondVersion, ['found in the second'], []]]]);

        $this->assertSame(['found in the first'], $this->factsOf($firstVersion));
        $this->assertSame(['found in the second'], $this->factsOf($secondVersion));
    }

    public function test_facts_hold_only_while_each_file_they_rest_on_is_the_same(): void
    {
        $version = FileFingerprint::ofFileCode(self::PATH, 'judged beside others');
        $beside = 'artisan';

        FactCache::putMany([
            self::SCAN => [self::PATH => [$version, ['found'], [$beside => ScanCache::fingerprintAt($beside)]]],
        ]);

        $this->assertSame(['found'], $this->factsOf($version));

        FactCache::putMany([self::SCAN => [self::PATH => [$version, ['found'], [$beside => 'as it was before']]]]);

        $this->assertNull($this->factsOf($version));
    }

    public function test_the_facts_stay_in_memory_when_only_the_app_has_a_redis(): void
    {
        $this->assertNotEmpty(config('database.redis.cache.host'));
        $this->assertInstanceOf(ArrayStore::class, FactCache::storeOn('')->getStore());
    }

    public function test_the_facts_go_to_the_redis_named_for_them_and_not_to_that_of_the_app(): void
    {
        $named = (string) config('database.redis.default.host');

        config(['database.redis.cache.host' => 'redis-of-the-app']);

        $store = FactCache::storeOn($named)->getStore();

        $this->assertInstanceOf(RedisStore::class, $store);
        $this->assertSame($named, $store->connection()->client()->getHost());
    }

    public function test_a_version_no_scan_judged_has_no_facts(): void
    {
        $this->assertNull($this->factsOf(FileFingerprint::ofFileCode(self::PATH, 'never judged')));
    }

    public function test_a_path_in_the_facts_is_that_of_the_checkout_that_reads_them(): void
    {
        $fingerprint = FileFingerprint::ofFileCode(self::PATH, 'names itself');

        FactCache::putMany([self::SCAN => [self::PATH => [$fingerprint, [base_path(self::PATH)], []]]]);

        $this->assertSame([base_path(self::PATH)], $this->factsOf($fingerprint));
    }

    public function test_a_path_in_the_middle_of_a_fact_is_stored_without_the_folder_of_the_checkout(): void
    {
        if (! FactCache::isShared()) {
            $this->markTestSkipped('The facts live in the memory of this process alone.');
        }

        $fingerprint = FileFingerprint::ofFileCode(self::PATH, 'names itself in a sentence');
        $places = base_path(self::PATH).':7 beside '.base_path('app/Other.php').' in Fixtures'.base_path('Zebra.php');
        $facts = ["call\t\"Greeting\"\t{$places}", 's:3:"a/b"'];

        FactCache::putMany([self::SCAN => [self::PATH => [$fingerprint, $facts, []]]]);

        $this->assertStringContainsString(
            '@checkout@/app/Greeting.php:7 beside @checkout@/app/Other.php in Fixtures'.base_path('Zebra.php'),
            $this->storedTextOf($fingerprint),
        );
        $this->assertSame($facts, $this->factsOf($fingerprint));
    }

    private function storedTextOf(string $fingerprint): string
    {
        $store = FactCache::repository()->getStore();

        $this->assertInstanceOf(RedisStore::class, $store);

        return (string) $store->connection()->command('hGet', ['scan-facts:by-version:'.self::SCAN, $fingerprint]);
    }

    /**
     * @return list<mixed>|null
     */
    private function factsOf(string $fingerprint): array|null
    {
        return FactCache::many([self::SCAN => [self::PATH => $fingerprint]])[self::SCAN][self::PATH];
    }
}
