<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use App\Support\Reflection\Reflector;
use PHPStan\PhpDocParser\Parser\PhpDocParser;
use PHPUnit\Framework\TestCase;
use Tests\Deprecated\Support\ScanCache\ParsedTreeCache;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

#[TimeLimit(seconds: 15, reason: 'It parses the project files it judges.')]
final class ParserPackagesTest extends TestCase
{
    public function test_the_php_parser_reads_a_file(): void
    {
        $statements = ParsedTreeCache::raw('snippet.php', '<?php echo 1;');

        $this->assertNotEmpty($statements);
    }

    public function test_the_docblock_parser_can_be_loaded(): void
    {
        $this->assertSame(PhpDocParser::class, Reflector::of(PhpDocParser::class)->name());
    }
}
