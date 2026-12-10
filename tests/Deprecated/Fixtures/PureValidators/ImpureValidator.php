<?php

declare(strict_types=1);

namespace Tests\Fixtures\PureValidators;

use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use App\Engine\Reflection\Reflector;
use PhpParser\Node;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use ReflectionClass;
use Symfony\Component\Process\Process;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

use function preg_match as matches;

/**
 * @extends ArchitectureValidator<mixed>
 */
final readonly class ImpureValidator extends ArchitectureValidator
{
    public function collect(ParsedFile $file): array
    {
        $found = [];
        $found[] = preg_match('/x/', $file->code);
        $found[] = matches('/x/', $file->code);
        $found[] = file_get_contents($file->path);
        $found[] = Reflector::of(self::class)->name();
        $found[] = new ReflectionClass(self::class);
        $found[] = new Process(['true']);
        $found[] = ParsedFile::fromPath($file->path);
        $reader = 'file';
        $found[] = $reader($file->path);
        $found[] = call_user_func('glob', '*');
        $found[] = new NodeFinder()->findInstanceOf($file->statements, Node::class);
        $found[] = new NodeTraverser();

        return $found;
    }

    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase {};
    }
}
