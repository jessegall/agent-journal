<?php

declare(strict_types=1);

namespace Tests\Engine\ScanCache;

use Illuminate\Redis\Connections\PhpRedisConnection;
use LogicException;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ScanCache\VersionLimit;

#[TestSubject(VersionLimit::class)]
final class VersionLimitTest extends EngineTestCase
{
    public function test_the_versions_used_longest_ago_go_above_the_limit(): void
    {
        $redis = $this->sortedSet();

        $this->assertSame([], new VersionLimit($redis, 'used', 3)->use(['first', 'second', 'third']));
        $this->assertSame([], new VersionLimit($redis, 'used', 3)->use(['first']));
        $this->assertSame(['second'], new VersionLimit($redis, 'used', 3)->use(['fourth']));
        $this->assertEqualsCanonicalizing(['third', 'first', 'fourth'], new VersionLimit($redis, 'used', 3)->kept());
    }

    public function test_a_process_counts_a_version_once(): void
    {
        $limit = new VersionLimit($this->sortedSet(), 'used', 1);

        $limit->use(['first']);

        $this->assertSame(['first'], $limit->use(['second']));
        $this->assertSame([], $limit->use(['first']));
        $this->assertSame(['second'], $limit->kept());
    }

    /**
     * A connection that keeps one sorted set in memory, as Redis does.
     */
    private function sortedSet(): PhpRedisConnection
    {
        return new class extends PhpRedisConnection
        {
            /**
             * @var array<string, float>
             */
            private array $scores = [];

            public function __construct() {}

            /**
             * @param  string  $method
             * @param  array<array-key, mixed>  $parameters
             */
            #[Override]
            public function command($method, array $parameters = []): mixed
            {
                asort($this->scores);

                return match ($method) {
                    'zAdd' => $this->add(array_values(array_slice($parameters, 1))),
                    'zCard' => count($this->scores),
                    'zPopMin' => $this->popped($parameters[1]),
                    'zRange' => array_keys($this->scores),
                    default => throw new LogicException("The sorted set knows no {$method}."),
                };
            }

            /**
             * @param  list<mixed>  $scored
             */
            private function add(array $scored): int
            {
                foreach (array_chunk($scored, 2) as [$score, $version]) {
                    $this->scores[$version] = $score;
                }

                return count($scored);
            }

            /**
             * @return array<string, float>
             */
            private function popped(int $count): array
            {
                $oldest = array_slice($this->scores, 0, $count, true);

                $this->scores = array_diff_key($this->scores, $oldest);

                return $oldest;
            }
        };
    }
}
