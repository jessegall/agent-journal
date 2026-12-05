<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * What one file declares and names, for finding a service only HTTP code uses: each concrete class with whether it
 * is HTTP code and which of its methods return an HTTP response, and each class the file's code names.
 *
 * @implements FileScan<array{kind: string, class: string, line: int, isHttp: bool, returnsResponse: bool}>
 */
final readonly class HttpOnlyServiceScan implements FileScan
{
    private const string RESPONSES = '#^(Illuminate\\\\Http(?!\\\\Client)|Symfony\\\\Component\\\\HttpFoundation|Inertia)\\\\#';

    public function key(): string
    {
        return 'http-only-services-2';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $namespace = $finder->findFirstInstanceOf($file->statements, Namespace_::class);
        $isHttp = $namespace?->name !== null && in_array('Http', $namespace->name->getParts(), true);
        $results = [];

        foreach ($finder->findInstanceOf($file->statements, Class_::class) as $class) {
            if ($class->isAbstract() || $class->namespacedName === null) {
                continue;
            }

            $results[] = [
                'kind' => 'declares',
                'class' => $class->namespacedName->toString(),
                'line' => $class->getStartLine(),
                'isHttp' => $isHttp,
                'returnsResponse' => array_any($class->getMethods(), self::returnsResponse(...)),
            ];
        }

        foreach ($finder->find($file->statements, self::isNamedClass(...)) as $name) {
            assert($name instanceof Name);
            $results[] = ['kind' => 'names', 'class' => $name->toString(), 'line' => $name->getStartLine(), 'isHttp' => $isHttp, 'returnsResponse' => false];
        }

        return $results;
    }

    private static function isNamedClass(Node $node): bool
    {
        return $node instanceof Name && ! $node->getAttribute('parent') instanceof Namespace_;
    }

    private static function returnsResponse(ClassMethod $method): bool
    {
        $returned = $method->returnType === null ? [] : [$method->returnType];
        $names = new NodeFinder()->findInstanceOf($returned, Name::class);

        return $method->isPublic() && array_any($names, fn (Name $name): bool => preg_match(self::RESPONSES, $name->toString()) === 1);
    }
}
