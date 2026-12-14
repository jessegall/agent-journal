<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use Override;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\HttpRequestCallScan;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The HTTP requests that send a body written as an array in place, or held in a variable the class fills with one:
 * a body leaves the server, so it is a Data object that maps its fields to the names the other side takes.
 *
 * @extends CodeValidator<array{line: int, fault: string}>
 */
final readonly class RawRequestBodyScan extends CodeValidator
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'raw-request-body-2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $fault = 'a request body written as an array: send a Data object';
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $arrayVariables = self::arrayVariablesIn($class);

            foreach (HttpRequestCallScan::in($class) as $request) {
                $body = HttpRequestCallScan::bodyOf($request);

                $isRaw = $body instanceof Array_
                    || ($body instanceof Variable && in_array($body->name, $arrayVariables, true));

                if ($isRaw) {
                    $results[] = [
                        'line' => $request->getStartLine(),
                        'fault' => $fault,
                    ];
                }
            }
        }

        return $results;
    }

    /**
     * The names of the variables the class fills with an array written in place.
     *
     * @param  Class_  $class
     * @return list<string>
     */
    private static function arrayVariablesIn(Class_ $class): array
    {
        $names = [];

        foreach (NodeIndex::findInstanceOf($class->stmts, Assign::class) as $assign) {
            if ($assign->expr instanceof Array_ && $assign->var instanceof Variable && is_string($assign->var->name)) {
                $names[] = $assign->var->name;
            }
        }

        return $names;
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
                    new FixtureCase('no request sends an array as its body', ['tests/Fixtures/HandBuiltRequests'], [
                        [
                            'line' => 21,
                            'fault' => 'a request body written as an array: send a Data object',
                        ],
                        [
                            'line' => 28,
                            'fault' => 'a request body written as an array: send a Data object',
                        ],
                    ]),
                    new FixtureCase('an array body written inline or in a variable is listed and a data body is not', ['tests/Fixtures/HandBuiltRequests'], [
                        [
                            'line' => 21,
                            'fault' => 'a request body written as an array: send a Data object',
                        ],
                        [
                            'line' => 28,
                            'fault' => 'a request body written as an array: send a Data object',
                        ],
                    ]),
                ];
            }
        };
    }
}
