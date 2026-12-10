<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Illuminate\Container\Container;
use Illuminate\Support\Facades\App;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Architecture\Engine\FixtureCase;

/**
 * @extends ArchitectureValidator<string>
 */
final readonly class HttpContainerAccessScan extends ArchitectureValidator
{
    public function key(): string
    {
        return 'http-container-access';
    }

    public function collect(ParsedFile $file): array
    {
        if (str_contains($file->path, '/Providers/') || str_ends_with($file->path, '/app/Http/Attributes/DataResolver.php')) {
            return [];
        }

        $calls = NodeIndex::find($file->statements, self::callsContainer(...));

        return array_map(fn ($call) => $call->getStartLine()."\tInject the dependency.", $calls);
    }

    private static function callsContainer(mixed $node): bool
    {
        if ($node instanceof FuncCall && $node->name instanceof Name) {
            return in_array($node->name->getLast(), ['app', 'resolve'], true);
        }

        if (! $node instanceof StaticCall || ! $node->class instanceof Name || ! $node->name instanceof Identifier) {
            return false;
        }

        $class = $node->class->toString();
        $method = $node->name->toString();

        return ($class === Container::class && $method === 'getInstance')
            || ($class === App::class && in_array($method, ['make', 'makeWith', 'get', 'resolve', 'call'], true));
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('direct container access is reported', ['tests/Fixtures/HttpContainerAccess/Http'], ['16	Inject the dependency.', '17	Inject the dependency.', '18	Inject the dependency.', '19	Inject the dependency.'])];
    }
}
