<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Resolvers;

use App\Deprecated\Support\Resolver\EntryPath;
use App\Deprecated\Support\Resolver\Exceptions\EntryValueRefused;
use App\Deprecated\Support\Resolver\ResolverContext;
use Tests\Fixtures\ScopeSourceValidator\FolderMove;
use Tests\Fixtures\ScopeSourceValidator\FolderVersion;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsMachinery(ResolverContext::class)]
final class ResolverContextTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_value_is_read_along_its_path_and_a_missing_word_is_refused(): void
    {
        $context = self::contextOf(['command' => new FolderMove('project-1', new FolderVersion(3))]);

        $this->assertSame(3, $context->value(new EntryPath('version.revision')));
        $this->assertThrows(fn () => $context->value(new EntryPath('version', 'event')), EntryValueRefused::class);
    }

    /**
     * @param  array<string, object>  $entries
     */
    private static function contextOf(array $entries): ResolverContext
    {
        return ResolverContext::of($entries);
    }
}
