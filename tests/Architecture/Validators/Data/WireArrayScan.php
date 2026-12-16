<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Validators\Data;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every toArray() call handed straight to a wire target, a JSON response or an MCP tool result, which turns a Data into
 * an array itself.
 *
 * @extends CodeValidator<array{line: int, target: string}>
 */
final readonly class WireArrayScan extends CodeValidator
{
    /**
     * The response classes.
     */
    private const array RESPONSE_CLASSES = [
        'JsonResponse',
        'Illuminate\\Http\\JsonResponse',
        'Symfony\\Component\\HttpFoundation\\JsonResponse',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'wire-arrays-3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Expr\MethodCall::class) as $call) {
            if (! $call->name instanceof Node\Identifier || $call->name->toString() !== 'toArray' || $call->args !== []) {
                continue;
            }

            $argument = $call->getAttribute('parent');
            $target = $argument instanceof Node\Arg ? self::targetOf($argument->getAttribute('parent')) : null;

            if ($target !== null) {
                $results[] = [
                    'line' => $call->getStartLine(),
                    'target' => $target,
                ];
            }
        }

        return $results;
    }

    /**
     * The wire target the call that takes the argument is, or none.
     */
    private static function targetOf(mixed $receiver): string|null
    {
        if ($receiver instanceof Expr\New_ && $receiver->class instanceof Node\Name
            && in_array($receiver->class->toString(), self::RESPONSE_CLASSES, true)) {
            return 'JsonResponse';
        }

        if ($receiver instanceof Expr\StaticCall && $receiver->class instanceof Node\Name
            && $receiver->class->getLast() === 'ToolResult' && $receiver->name instanceof Node\Identifier
            && $receiver->name->toString() === 'succeeded') {
            return 'ToolResult::succeeded';
        }

        return null;
    }

    // ----------[ Tests ]----------

    /**
     * A Data goes over the wire as it is: a JSON response and an MCP tool result turn it into an array themselves, so no
     * code calls toArray() to hand it to them.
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
                    new FixtureCase('a hand made array for the wire is caught', ['tests/Fixtures/Architecture/WireArrays/HandsArraysToTheWire.php'], [
                        [
                            'line' => 18,
                            'target' => 'JsonResponse',
                        ],
                        [
                            'line' => 23,
                            'target' => 'ToolResult::succeeded',
                        ],
                    ]),
                ];
            }

            /**
             * The how to fix.
             */
            private const string HOW_TO_FIX = "Hand the Data itself; the response or the tool result turns it into an array:\n";

            public function test_no_data_is_turned_into_an_array_by_hand_for_the_wire(): void
            {
                $found = [];

                foreach (CodeValidatorRegistry::findingsInFolders(WireArrayScan::class, [
                    app_path(),
                    ...DomainFileReader::domainCode(),
                ]) as $path => $calls) {
                    foreach ($calls as $call) {
                        $found[] = substr($path, strlen(base_path()) + 1).":{$call['line']} {$call['target']}";
                    }
                }

                $this->assertNoResults($found, self::HOW_TO_FIX.implode("\n", $found));
            }

            public function test_a_hand_made_array_for_the_wire_is_caught(): void
            {
                $fixture = base_path('tests/Fixtures/Architecture/WireArrays/HandsArraysToTheWire.php');

                $targets = array_column(CodeValidatorRegistry::findings(WireArrayScan::class, [$fixture]), 'target');

                $this->assertSame(['JsonResponse', 'ToolResult::succeeded'], $targets);
            }
        };
    }
}
