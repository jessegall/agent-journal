<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * The places of a file that build an HTTP request by hand instead of through the HTTP client: a socket opened with
 * stream_socket_client or fsockopen in a function that writes to it, and a string that holds a request line such as
 * "POST /exec/1/start HTTP/1.1".
 *
 * @extends ArchitectureValidator<array{line: int, fault: string}>
 */
final readonly class HandBuiltRequestScan extends ArchitectureValidator
{
    private const array SOCKET_OPENERS = ['stream_socket_client', 'fsockopen', 'pfsockopen'];

    private const string REQUEST_LINE = '#^(GET|POST|PUT|PATCH|DELETE|HEAD|OPTIONS) \S+ HTTP/\d#';

    public function key(): string
    {
        return 'hand-built-request-2';
    }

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
                    $results[] = ['line' => $call->getStartLine(), 'fault' => 'a socket opened by hand to send a request: send it through the HTTP client'];
                }
            }
        }

        foreach (NodeIndex::find($file->statements, fn (Node $node) => self::holdsRequestLine($node)) as $text) {
            $results[] = ['line' => $text->getStartLine(), 'fault' => 'an HTTP request written as text: send it through the HTTP client'];
        }

        return $results;
    }

    /**
     * The function calls of the function's body.
     *
     * @return array<FuncCall>
     */
    private static function functionCallsIn(Node\FunctionLike $function): array
    {
        return NodeIndex::findInstanceOf($function->getStmts() ?? [], FuncCall::class);
    }

    /**
     * @param  list<string>  $names
     */
    private static function isNamed(FuncCall $call, array $names): bool
    {
        return $call->name instanceof Node\Name && in_array(strtolower($call->name->getLast()), $names, true);
    }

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
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('no request of the project is built by hand', ['tests/Deprecated/Fixtures/HandBuiltRequests'], [['line' => 18, 'fault' => 'a socket opened by hand to send a request: send it through the HTTP client'], ['line' => 19, 'fault' => 'an HTTP request written as text: send it through the HTTP client']]), new FixtureCase('a socket and a written request line are listed and the http client is not', ['tests/Deprecated/Fixtures/HandBuiltRequests'], [['line' => 18, 'fault' => 'a socket opened by hand to send a request: send it through the HTTP client'], ['line' => 19, 'fault' => 'an HTTP request written as text: send it through the HTTP client']])];
            }
        };
    }
}
