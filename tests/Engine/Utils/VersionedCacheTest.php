<?php

declare(strict_types=1);

namespace Tests\Engine\Utils;

use App\Engine\Utils\VersionedCache;
use Illuminate\Contracts\Cache\Repository;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(VersionedCache::class)]
final class VersionedCacheTest extends EngineTestCase
{
    public function test_a_change_is_made_of_what_stands_there(): void
    {
        $values = $this->app->make(VersionedCache::class);

        $this->assertSame([], $values->read('list'));

        $values->change('list', 60, static fn (array $list): array => [...$list, 'one']);
        $values->change('list', 60, static fn (array $list): array => [...$list, 'two']);

        $this->assertSame(['one', 'two'], $values->read('list'));
    }

    public function test_two_changes_at_the_same_moment_both_stand_and_neither_waits(): void
    {
        $values = $this->app->make(VersionedCache::class);
        $tries = 0;

        $list = $values->change('list', 60, static function (array $list) use ($values, &$tries): array {
            if (++$tries === 1) {
                $values->change('list', 60, static fn (array $other): array => [...$other, 'of another']);
            }

            return [...$list, 'of mine'];
        });

        $this->assertSame(2, $tries);
        $this->assertSame(['of another', 'of mine'], $list);
        $this->assertSame($list, $values->read('list'));
    }

    public function test_a_version_whose_writer_was_cut_off_is_still_the_newest(): void
    {
        $values = $this->app->make(VersionedCache::class);

        $values->change('list', 60, static fn (): array => ['one']);

        $this->app->make(Repository::class)->add('list:2', ['two'], 60);

        $this->assertSame(['two'], $values->read('list'));

        $values->change('list', 60, static fn (array $list): array => [...$list, 'three']);

        $this->assertSame(['two', 'three'], $values->read('list'));
    }
}
