<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;

/**
 * The HTTP requests of a class that write the same route prefix again, such as two requests to "/containers/...":
 * a method that holds the prefix, like containers() with its base address, takes its place so no prefix repeats.
 *
 * @implements FileScan<array{line: int, fault: string}>
 */
final readonly class RepeatedRoutePrefixScan implements FileScan
{
    private const array REQUEST_METHODS = ['get', 'post', 'put', 'patch', 'delete', 'head'];

    public function key(): string
    {
        return 'repeated-route-prefix-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $finder = new NodeFinder();
        $results = [];

        foreach ($finder->findInstanceOf($file->statements, Class_::class) as $class) {
            $requestsByPrefix = [];

            foreach ($finder->findInstanceOf($class->stmts, MethodCall::class) as $call) {
                $prefix = self::prefixOf($call);

                if ($prefix !== null) {
                    $requestsByPrefix[$prefix][] = $call->getStartLine();
                }
            }

            foreach ($requestsByPrefix as $prefix => $lines) {
                foreach (count($lines) > 1 ? $lines : [] as $line) {
                    $results[] = [
                        'line' => $line,
                        'fault' => "the route prefix /{$prefix} is written again: make a method that holds it as a base address",
                    ];
                }
            }
        }

        return $results;
    }

    /**
     * The first path segment of a request's address, such as containers for "/containers/{$id}/start"; none for a
     * call that is no request, an address with no path, or one that starts with a value.
     */
    private static function prefixOf(MethodCall $call): string|null
    {
        $isRequest = $call->name instanceof Node\Identifier
            && in_array(strtolower($call->name->toString()), self::REQUEST_METHODS, true);
        $address = $isRequest ? self::addressOf($call->getArgs()[0]->value ?? null) : null;

        if ($address === null || ! str_contains($address, '/')) {
            return null;
        }

        $path = (string) preg_replace('#^https?://[^/]+#', '', $address);
        $segment = explode('/', ltrim($path, '/'))[0];

        return $segment === '' || str_contains($segment, '{') ? null : $segment;
    }

    /**
     * The address as written, each interpolated value shown as {}.
     */
    private static function addressOf(Node|null $value): string|null
    {
        return match (true) {
            $value instanceof String_ => $value->value,
            $value instanceof InterpolatedString => implode('', array_map(
                fn (Node $part) => $part instanceof Node\InterpolatedStringPart ? $part->value : '{}',
                $value->parts,
            )),
            default => null,
        };
    }
}
