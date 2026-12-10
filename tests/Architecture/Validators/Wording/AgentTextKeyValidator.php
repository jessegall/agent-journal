<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Illuminate\Support\Str;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Each text key a file asks for: AgentText::of(...), Decision::deny(...), texts->render(...), new ContextLine(...) and
 * new MessageLine(...). A fact is "key<TAB>name" for a key written out as a single-quoted dotted name, and
 * "built<TAB>line" for an AgentText::of key that is built or written another way.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class AgentTextKeyValidator extends ArchitectureValidator
{
    public const string KEY = 'key';

    public const string BUILT = 'built';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'agent-text-key:1';
    }

    public function collect(ParsedFile $file): array
    {
        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, StaticCall::class) as $call) {
            $facts = [...$facts, ...self::factsOf($call->class, $call->name, $call->args, $call->getStartLine())];
        }

        foreach (NodeIndex::findInstanceOf($file->statements, MethodCall::class) as $call) {
            $isTextsRender = $call->var instanceof PropertyFetch
                && $call->var->name instanceof Identifier
                && $call->var->name->toString() === 'texts';

            if ($isTextsRender && $call->name instanceof Identifier && $call->name->toString() === 'render') {
                $facts = [...$facts, ...self::literalFact($call->args, $call->getStartLine())];
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, New_::class) as $new) {
            $isLine = $new->class instanceof Name && in_array($new->class->getLast(), ['ContextLine', 'MessageLine'], true);

            if ($isLine) {
                $facts = [...$facts, ...self::literalFact($new->args, $new->getStartLine())];
            }
        }

        return $facts;
    }

    public function message(): string
    {
        return 'Register each text key in a lang/en/agent.php file, ask for each registered key, and write a key out.';
    }

    /**
     * @param  array<array-key, mixed>  $arguments
     * @return list<string>
     */
    private static function factsOf(Expr|Name $class, mixed $method, array $arguments, int $line): array
    {
        if (! $class instanceof Name || ! $method instanceof Identifier) {
            return [];
        }

        if ($class->getLast() === 'AgentText' && $method->toString() === 'of') {
            return self::fact($arguments, $line);
        }

        if ($class->getLast() === 'Decision' && $method->toString() === 'deny') {
            return self::literalFact($arguments, $line);
        }

        return [];
    }

    /**
     * The fact of a first argument that is a string literal; any other argument is no key.
     *
     * @param  array<array-key, mixed>  $arguments
     * @return list<string>
     */
    private static function literalFact(array $arguments, int $line): array
    {
        $first = $arguments[0] ?? null;

        return $first instanceof Arg && $first->value instanceof String_ ? self::fact($arguments, $line) : [];
    }

    /**
     * @param  array<array-key, mixed>  $arguments
     * @return list<string>
     */
    private static function fact(array $arguments, int $line): array
    {
        $first = $arguments[0] ?? null;

        if (! $first instanceof Arg) {
            return [];
        }

        $value = $first->value;
        $isWrittenOut = $value instanceof String_
            && $value->getAttribute('kind') === String_::KIND_SINGLE_QUOTED
            && self::regexMatch('/^[a-z_]+(\.[a-z_]+)+$/', $value->value) === 1;

        return $isWrittenOut ? [self::KEY."\t{$value->value}"] : [self::BUILT."\t{$line}"];
    }

    // ----------[ Tests ]----------

    /**
     * Every text the journal puts in an agent's context is registered beforehand: each key the code asks for is in a
     * language file, each registered key is asked for somewhere, and a key is always written out, never built.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            public function test_every_key_requested_for_is_registered(): void
            {
                $this->assertNoResults(array_values(array_diff($this->usedKeys(), $this->registeredKeys())));
            }

            public function test_every_registered_key_is_requested_for(): void
            {
                $this->assertNoResults(array_values(array_diff($this->registeredKeys(), $this->usedKeys())));
            }

            public function test_a_key_is_written_out_where_it_is_requested_for(): void
            {
                $built = [];

                foreach ($this->uses() as $path => $facts) {
                    foreach ($facts as $fact) {
                        [$kind, $detail] = explode("\t", $fact, 2);

                        if ($kind === AgentTextKeyValidator::BUILT) {
                            $built[] = "{$path}:{$detail}";
                        }
                    }
                }

                $this->assertNoResults($built);
            }

            /**
             * @return list<string>
             */
            private function registeredKeys(): array
            {
                $keys = $this->flattened('core', require base_path('lang/en/agent.php'));

                foreach (DomainFileReader::pathsMatching(base_path('domain/*/lang/en/agent.php')) as $file) {
                    $owner = Str::snake(basename(dirname($file, 3)));
                    array_push($keys, ...$this->flattened($owner, require $file));
                }

                sort($keys);

                return $keys;
            }

            /**
             * @param  array<string, mixed>  $texts
             * @return list<string>
             */
            private function flattened(string $prefix, array $texts): array
            {
                $keys = [];

                foreach ($texts as $name => $text) {
                    if (is_array($text)) {
                        $flattened = $this->flattened("{$prefix}.{$name}", $text);
                        array_push($keys, ...$flattened);

                        continue;
                    }

                    $keys[] = "{$prefix}.{$name}";
                }

                return $keys;
            }

            /**
             * @return list<string>
             */
            private function usedKeys(): array
            {
                $keys = [];

                foreach ($this->uses() as $facts) {
                    foreach ($facts as $fact) {
                        [$kind, $detail] = explode("\t", $fact, 2);

                        if ($kind === AgentTextKeyValidator::KEY) {
                            $keys[] = $detail;
                        }
                    }
                }

                $keys = array_values(array_unique($keys));
                sort($keys);

                return $keys;
            }

            /**
             * What each source file asks for, by its path from the project, leaving out tests and language files.
             *
             * @return array<string, list<string>>
             */
            private function uses(): array
            {
                $found = ArchitectureTester::findingsByFile(
                    AgentTextKeyValidator::class,
                    [app_path(), ...DomainFileReader::domainCode()],
                );
                $uses = [];

                foreach ($found as $file => $facts) {
                    $path = substr($file, strlen(base_path()) + 1);

                    if (! str_contains($path, '/tests/') && ! str_contains($path, '/lang/')) {
                        $uses[$path] = $facts;
                    }
                }

                return $uses;
            }
        };
    }
}
