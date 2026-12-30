<?php

declare(strict_types=1);

namespace Tests\Engine\Utils;

use App\Engine\Utils\SharedValues;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The shared values against a real Redis.
 */
#[TestSubject(SharedValues::class)]
final class SharedValuesTest extends EngineTestCase
{
    private SharedValues $values;

    private string $key;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->values = $this->app->make(SharedValues::class);
        $this->key = 'shared-values-test:'.Str::random();

        $this->beforeApplicationDestroyed(fn () => Redis::connection('cache')->del($this->key));
    }

    public function test_a_change_is_made_of_what_stands_there_and_kept_for_its_time(): void
    {
        $this->assertSame([], $this->values->read($this->key));

        $this->values->change($this->key, 60, static fn (array $list): array => [
            ...$list,
            'at' => 1.5,
        ]);

        $this->values->change($this->key, 60, static fn (array $list): array => [
            ...$list,
            'words' => ['a', 'b'],
        ]);

        $this->assertSame([
            'at' => 1.5,
            'words' => ['a', 'b'],
        ], $this->values->read($this->key));

        $this->assertGreaterThan(50, Redis::connection('cache')->ttl($this->key));
    }

    public function test_two_changes_at_the_same_moment_both_stand_and_neither_waits(): void
    {
        $tries = 0;

        $list = $this->values->change($this->key, 60, function (array $list) use (&$tries): array {
            if (++$tries === 1) {
                $this->values->change($this->key, 60, static fn (array $other): array => [...$other, 'of another']);
            }

            return [...$list, 'of mine'];
        });

        $this->assertSame(2, $tries);
        $this->assertSame(['of another', 'of mine'], $list);
        $this->assertSame($list, $this->values->read($this->key));
    }
}
