<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The places of a file that build an HTTP request by hand instead of through the HTTP client: a socket opened with
 * stream_socket_client or fsockopen in a function that writes to it, and a string that holds a request line such as
 * "POST /exec/1/start HTTP/1.1".
 *
 * @extends CodeValidator<array{line: int, fault: string}>
 */
final readonly class HandBuiltRequestScan extends CodeValidator
{
    /**
     * The socket openers.
     */
    private const array SOCKET_OPENERS = [
        'stream_socket_client',
        'fsockopen',
        'pfsockopen',
    ];

    /**
     * The request line.
     */
    private const string REQUEST_LINE = '#^(GET|POST|PUT|PATCH|DELETE|HEAD|OPTIONS) \S+ HTTP/\d#';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'hand-built-request-2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Node\FunctionLike::class) as $function) {
            $calls = self::functionCallsIn($function);

            // A socket only probed for an answer, such as a port check, sends no request and passes.
            if (! array_any($calls, fn (FuncCall $call) => self::isNamed($call, ['fwrite', 'fputs']))) {
                continue;
            }

            foreach ($calls as $call) {
                if (self::isNamed($call, self::SOCKET_OPENERS)) {
                    $results[] = [
                        'line' => $call->getStartLine(),
                        'fault' => 'a socket opened by hand to send a request: send it through the HTTP client',
                    ];
                }
            }
        }

        foreach (NodeIndex::find($file->statements, fn (Node $node) => self::holdsRequestLine($node)) as $text) {
            $results[] = [
                'line' => $text->getStartLine(),
                'fault' => 'an HTTP request written as text: send it through the HTTP client',
            ];
        }

        return $results;
    }

    /**
     * The function calls of the function's body.
     *
     * @param  Node\FunctionLike  $function
     * @return array<FuncCall>
     */
    private static function functionCallsIn(Node\FunctionLike $function): array
    {
        return NodeIndex::findInstanceOf($function->getStmts() ?? [], FuncCall::class);
    }

    /**
     * @param  FuncCall  $call
     * @param  list<string>  $names
     * @return bool
     */
    private static function isNamed(FuncCall $call, array $names): bool
    {
        return $call->name instanceof Node\Name && in_array(strtolower($call->name->getLast()), $names, true);
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function holdsRequestLine(Node $node): bool
    {
        $text = match (true) {
            $node instanceof String_ => $node->value,
            $node instanceof InterpolatedString => implode('', array_map(
                fn (Node $piece) => $piece instanceof Node\InterpolatedStringPart ? $piece->value : 'x',
                $node->parts,
            )),
            default => '',
        };

        return self::regexMatch(self::REQUEST_LINE, $text) === 1;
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
                    new FixtureCase('no request of the project is built by hand', ['tests/Fixtures/HandBuiltRequests'], [
                        [
                            'line' => 18,
                            'fault' => 'a socket opened by hand to send a request: send it through the HTTP client',
                        ],
                        [
                            'line' => 19,
                            'fault' => 'an HTTP request written as text: send it through the HTTP client',
                        ],
                    ]),
                    new FixtureCase('a socket and a written request line are listed and the http client is not', ['tests/Fixtures/HandBuiltRequests'], [
                        [
                            'line' => 18,
                            'fault' => 'a socket opened by hand to send a request: send it through the HTTP client',
                        ],
                        [
                            'line' => 19,
                            'fault' => 'an HTTP request written as text: send it through the HTTP client',
                        ],
                    ]),
                ];
            }
        };
    }
}
