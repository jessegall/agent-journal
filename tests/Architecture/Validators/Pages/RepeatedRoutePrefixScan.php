<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\HttpRequestCallScan;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The HTTP requests of a class that write the same route prefix again, such as two requests to "/containers/...":
 * a method that holds the prefix, like containers() with its base address, takes its place so no prefix repeats.
 *
 * @extends CodeValidator<array{line: int, fault: string}>
 */
final readonly class RepeatedRoutePrefixScan extends CodeValidator
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'repeated-route-prefix-2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $requestsByPrefix = [];

            foreach (HttpRequestCallScan::in($class) as $request) {
                $prefix = self::prefixOf($request);

                if ($prefix !== null) {
                    $requestsByPrefix[$prefix][] = $request->getStartLine();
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
     * The first path segment of a request's address, such as containers for "/containers/{$id}/start"; none for an
     * address with no path, or one that starts with a value.
     */
    private static function prefixOf(MethodCall $request): string|null
    {
        $address = self::addressOf($request->getArgs()[0]->value ?? null);

        if ($address === null || ! str_contains($address, '/')) {
            return null;
        }

        $path = (string) self::regexReplace('#^https?://[^/]+#', '', $address);
        $segment = explode('/', ltrim($path, '/'))[0];

        if ($segment === '' || str_contains($segment, '{')) {
            return null;
        }

        return $segment;
    }

    /**
     * The address as written, each interpolated value shown as {}.
     */
    private static function addressOf(Node|null $value = null): string|null
    {
        return match (true) {
            $value instanceof String_ => $value->value,
            $value instanceof InterpolatedString => implode('', array_map(
                fn (Node $piece) => $piece instanceof Node\InterpolatedStringPart ? $piece->value : '{}',
                $value->parts,
            )),
            default => null,
        };
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('no class writes a route prefix twice', ['tests/Fixtures/HandBuiltRequests'], [
                        [
                            'line' => 28,
                            'fault' => 'the route prefix /exec is written again: make a method that holds it as a base address',
                        ],
                        [
                            'line' => 33,
                            'fault' => 'the route prefix /exec is written again: make a method that holds it as a base address',
                        ],
                    ]),
                    new FixtureCase('two requests on one prefix are listed and a request on a held base is not', ['tests/Fixtures/HandBuiltRequests'], [
                        [
                            'line' => 28,
                            'fault' => 'the route prefix /exec is written again: make a method that holds it as a base address',
                        ],
                        [
                            'line' => 33,
                            'fault' => 'the route prefix /exec is written again: make a method that holds it as a base address',
                        ],
                    ]),
                ];
            }
        };
    }
}
