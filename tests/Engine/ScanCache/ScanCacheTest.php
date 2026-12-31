<?php

declare(strict_types=1);

namespace Tests\Engine\ScanCache;

use Tests\Fixtures\ScanCache\ExpensiveRule;
use Tests\Fixtures\ScanCache\ModestRule;
use Tests\Fixtures\ScanCache\UnseenRule;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ScanCache\CountedRedisConnection;
use Tests\Support\ScanCache\Exceptions\RuleDoesTooMuchWork;
use Tests\Support\ScanCache\FactCache;
use Tests\Support\ScanCache\ScanCache;

/**
 * A walk sends as many requests for many files of a batch as for few, and refuses a rule that does too much work.
 */
#[TestSubject(ScanCache::class)]
final class ScanCacheTest extends EngineTestCase
{
    public function test_a_batch_of_files_takes_no_more_requests_than_one_of_few(): void
    {
        if (! FactCache::isShared()) {
            $this->markTestSkipped('Nothing is asked without a store.');
        }

        $few = $this->requestCountOfWalk(5);
        $many = $this->requestCountOfWalk(50);

        $this->assertSame($few, $many);
    }

    public function test_a_rule_that_searches_the_whole_tree_again_and_again_is_refused_by_name(): void
    {
        $this->expectException(RuleDoesTooMuchWork::class);
        $this->expectExceptionMessage(ExpensiveRule::class);

        ScanCache::findings(new ExpensiveRule(), [__FILE__]);
    }

    public function test_a_rule_that_looks_at_the_whole_tree_once_is_let_through(): void
    {
        $this->assertSame([], ScanCache::findings(new ModestRule(), [__FILE__]));
    }

    /**
     * The requests of a walk over so many files the store holds no facts of, with a rule that reads only their code.
     */
    private function requestCountOfWalk(int $count): int
    {
        $rule = new UnseenRule(bin2hex(random_bytes(8)));
        $files = [];

        foreach (range(1, $count) as $number) {
            $files[] = $file = sys_get_temp_dir()."/scan-cache-{$rule->key()}-{$number}.php";

            file_put_contents($file, "<?php // {$rule->key()} {$number}");
        }

        try {
            $before = CountedRedisConnection::requestCount();

            ScanCache::findings($rule, $files);

            return CountedRedisConnection::requestCount() - $before;
        } finally {
            array_map(unlink(...), $files);
            ScanCache::forget();
        }
    }
}
