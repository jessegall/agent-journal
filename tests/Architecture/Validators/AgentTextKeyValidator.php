<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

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
}
