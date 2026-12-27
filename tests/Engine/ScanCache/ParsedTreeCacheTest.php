<?php

declare(strict_types=1);

namespace Tests\Engine\ScanCache;

use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\ScanCache\FactCache;
use Tests\Support\ScanCache\FileFingerprint;
use Tests\Support\ScanCache\ParsedTreeCache;

/**
 * A file is parsed once while its tree is kept, and again after a full store let go of the tree.
 */
#[TestSubject(ParsedTreeCache::class)]
final class ParsedTreeCacheTest extends EngineTestCase
{
    private const string PATH = 'app/Greeting.php';

    public function test_a_file_whose_tree_is_gone_is_parsed_again(): void
    {
        if (! FactCache::isShared()) {
            $this->markTestSkipped('No tree is kept without a store.');
        }

        $code = '<?php $greeting = "'.Str::ulid().'";';
        $before = ParsedTreeCache::parseCount();

        $first = ParsedTreeCache::raw(self::PATH, $code);
        ParsedTreeCache::raw(self::PATH, $code);

        $this->assertSame(1, ParsedTreeCache::parseCount() - $before);

        FactCache::repository()->forget(ParsedTreeCache::keyOf(FileFingerprint::ofFileCode(self::PATH, $code)));

        $this->assertEquals($first, ParsedTreeCache::raw(self::PATH, $code));
        $this->assertSame(2, ParsedTreeCache::parseCount() - $before);
    }
}
