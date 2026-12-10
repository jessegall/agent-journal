<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * The renders that wrap a bare key in AgentText::of('<key>') with no values: render() takes the key itself.
 *
 * @extends ArchitectureValidator<array{line: int, fault: string}>
 */
final readonly class WrappedTextKeyScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'wrapped-text-key-1';
    }

    public function collect(ParsedFile $file): array
    {
        $fault = 'a bare key wrapped in AgentText::of(): pass the key to render() itself';
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, MethodCall::class) as $call) {
            $isRender = $call->name instanceof Node\Identifier && $call->name->toString() === 'render'
                && ! $call->isFirstClassCallable();
            $text = $isRender ? $call->getArgs()[0]->value ?? null : null;

            if ($text instanceof StaticCall && self::isBareKeyText($text)) {
                $results[] = ['line' => $call->getStartLine(), 'fault' => $fault];
            }
        }

        return $results;
    }

    private static function isBareKeyText(StaticCall $call): bool
    {
        return $call->class instanceof Node\Name
            && $call->class->getLast() === 'AgentText'
            && $call->name instanceof Node\Identifier
            && $call->name->toString() === 'of'
            && count($call->getArgs()) === 1;
    }

    // ----------[ Tests ]----------

    /**
     * An agent text with no values is rendered from its key, render('<key>'), never wrapped in AgentText::of('<key>').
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
                return [new FixtureCase('a wrapped key is listed and a plain key or a text with values is not', ['tests/Deprecated/Fixtures/WrappedTextKeys', 'tests/Deprecated/Fixtures/WrappedTextKeys/AttentionPrompt.php'], [['line' => 19, 'fault' => 'a bare key wrapped in AgentText::of(): pass the key to render() itself']])];
            }

            #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
            public function test_no_render_wraps_a_bare_key(): void
            {
                $folders = [base_path('app'), ...DomainFileReader::domainCode()];

                $this->assertNoResults($this->faultsIn($folders));
            }

            public function test_a_wrapped_key_is_listed_and_a_plain_key_or_a_text_with_values_is_not(): void
            {
                $actual = array_map(
                    fn (string $fault) => explode("\t", $fault)[0],
                    $this->faultsIn([base_path('tests/Deprecated/Fixtures/WrappedTextKeys')]),
                );
                $this->assertSame(['tests/Deprecated/Fixtures/WrappedTextKeys/AttentionPrompt.php:19'], $actual);
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function faultsIn(array $folders): array
            {
                $faults = [];

                foreach (ArchitectureTester::findingsInFolders(WrappedTextKeyScan::class, $folders) as $path => $results) {
                    foreach ($results as $result) {
                        $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
                    }
                }

                return $faults;
            }
        };
    }
}
