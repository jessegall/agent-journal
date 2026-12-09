<?php

declare(strict_types=1);

namespace Tests\Fixtures\ArchitectureCodeReads;

use App\Support\Reflection\Reflector;
use Illuminate\Support\Facades\File;
use PhpParser\NodeTraverser;
use ReflectionClass;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A check that lists files, reflects, builds a traverser, searches code as text and writes PHP from a template: every
 * way the scan finds beside parsing, and the plain text searches it leaves alone.
 */
final class TextReadingTest
{
    private const string TEMPLATE = <<<'PHP'
        <?php

        final class Written {}
        PHP;

    private const string MESSAGE = <<<'TEXT'
        A plain message.
        TEXT;

    public function test_reads_the_code_as_text(ParsedFile $file, string $name): void
    {
        $paths = glob('app/*');
        $files = File::allFiles('app');
        $class = new ReflectionClass(self::class);
        $helper = Reflector::of($this);
        $traverser = new NodeTraverser();
        $found = preg_match('/final class/', $file->code);
        $read = str_contains((string) file_get_contents('app/Entity.php'), 'class');
        $named = str_contains($name, 'class');
    }
}
