<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Texts;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Attribute;
use PhpParser\Node\Const_;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\MatchArm;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\PropertyItem;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;
use Tests\Architecture\Support\NameWordSplitter;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Reads the texts of a PHP file, and decides by what each is handed to whether it shows on a page or to an agent.
 */
final readonly class PhpTextReader
{
    /**
     * A name with one of these words holds a text.
     */
    private const array TEXT_WORDS = [
        'brief',
        'caption',
        'confirm',
        'description',
        'empty',
        'heading',
        'help',
        'hint',
        'instructions',
        'label',
        'labels',
        'line',
        'message',
        'messages',
        'notice',
        'placeholder',
        'question',
        'reason',
        'refuse',
        'summary',
        'text',
        'title',
        'titled',
    ];

    /**
     * The attributes whose text an agent reads.
     */
    private const array TEXT_ATTRIBUTES = [
        'Description',
        'Help',
        'Instructions',
        'Title',
    ];

    /**
     * The calls that write to a log.
     */
    private const array LOG_CALLS = [
        'debug',
        'error',
        'info',
        'log',
        'logged',
        'warning',
    ];

    /**
     * The calls that take a name, a pattern or a query.
     */
    private const array CODE_CALLS = [
        'contains',
        'field',
        'insert',
        'json',
        'listen',
        'select',
        'selectone',
        'statement',
        'isgranted',
        'strlen',
        'str_contains',
        'str_replace',
        'str_starts_with',
        'str_ends_with',
        'explode',
        'implode',
        'startswith',
    ];

    public function __construct(private CodebaseTree $tree) {}

    /**
     * Every text of the file, a name or a code left out.
     *
     * @return list<ProjectText>
     */
    public function textsOf(TreeFile $file): array
    {
        $texts = [];

        foreach ($file->find($this->isWhole(...)) as $node) {
            $words = $this->wordsOf($node);

            if ($this->hasWords($words)) {
                $texts[] = $this->textAt($node, $words, $file->path);
            }
        }

        return array_values(array_filter($texts));
    }

    /**
     * The text with its key or the reason it stays; null for a single word that is a name.
     */
    private function textAt(Node $node, string $words, string $path): ProjectText|null
    {
        $holder = $this->holderOf($node);
        $name = $this->nameOf($holder);
        $isSentence = str_contains(trim($words), ' ');
        $isNamedText = $this->namesText($name);
        $line = $node->getStartLine();
        $reason = $this->reasonToStay($holder, $name, $words);

        if ($reason !== '') {
            if ($isSentence) {
                return ProjectText::left($words, $path, $line, $reason);
            }

            return null;
        }

        $isLabel = $this->memberAround($node) === 'label';

        if ($isNamedText && ! $isLabel && $this->isCodeWord($words)) {
            return ProjectText::left($words, $path, $line, 'a single word in small letters, so a name');
        }

        if ($isNamedText || $isSentence) {
            return ProjectText::moved($words, $path, $line, $this->keyOf($node, $name));
        }

        return null;
    }

    /**
     * Why nobody reads the text; empty when somebody may.
     */
    private function reasonToStay(Node $holder, string $name, string $words): string
    {
        $call = $holder instanceof Arg ? $holder->getAttribute('parent') : null;
        $callName = $call === null ? '' : strtolower($this->callNameOf($call));

        return match (true) {
            $call instanceof Attribute && ! in_array($this->callNameOf($call), self::TEXT_ATTRIBUTES, true) => 'a name in an attribute',
            in_array($callName, self::LOG_CALLS, true) => 'a line of a log',
            preg_match('/^(select|insert|create|update|delete|drop|alter|with|set)\s/', $words) === 1 => 'a query',
            preg_match('/^([\/~#]).*\1[a-zA-Z]*$/s', $words) === 1 => 'a pattern',
            $this->memberAround($holder) === 'rules' => 'a rule for a form',
            in_array($callName, self::CODE_CALLS, true) => 'a value the code compares or looks up',
            preg_match('/^[^\p{Lu}:].*(&&|\$\(|; |\| |>\/)|^[a-z\/.]+ -/su', $words) === 1 => 'a command of the shell',
            preg_match('/^(\*\*\*|#) |\b[a-z]+(_[a-z]+)+ as |[a-z]+[A-Z][a-z]+ as /', $words) === 1 => 'a name the code reads',
            $this->isDeveloperError($holder, $call) => 'an error only a developer sees',
            $holder instanceof Expr\BinaryOp,
            $holder instanceof Expr\ArrayDimFetch => 'a value the code compares or looks up',
            default => '',
        };
    }

    /**
     * Whether the text is the message of an exception that is no refusal.
     */
    private function isDeveloperError(Node $holder, Node|null $call): bool
    {
        if (! $call instanceof Expr\New_ || ! $call->class instanceof Name) {
            return false;
        }

        $class = CodebaseTree::resolvedNameOf($call->class);

        if (in_array($class, ['self', 'static'], true)) {
            $class = $this->classAround($holder);
        }

        $ancestors = $this->ancestorsOf($class);
        $isException = array_any($ancestors, static fn (string $ancestor): bool => preg_match('/(Exception|Error)$/', $ancestor) === 1);

        return $isException && ! array_any($ancestors, static fn (string $ancestor): bool => str_ends_with($ancestor, 'Refusal'));
    }

    /**
     * The class and every class it extends, as far as the project declares them.
     *
     * @return list<string>
     */
    private function ancestorsOf(string $class): array
    {
        $ancestors = [$class];
        $declaration = $this->tree->classDeclaration($class);

        while ($declaration instanceof Stmt\Class_ && $declaration->extends !== null) {
            $parent = CodebaseTree::resolvedNameOf($declaration->extends);

            $ancestors[] = $parent;

            $declaration = $this->tree->classDeclaration($parent);
        }

        return $ancestors;
    }

    /**
     * The key the place of the text gives.
     */
    private function keyOf(Node $node, string $name): string
    {
        $members = [
            $this->memberAround($node),
            $this->fieldAround($node),
            $name,
        ];

        return TextKeyName::ofClass($this->classAround($node), $members);
    }

    /**
     * Whether the node is a text as a whole, not a part of a longer one.
     */
    private function isWhole(Node $node): bool
    {
        $isText = $node instanceof Scalar\String_ || $node instanceof Scalar\InterpolatedString || $node instanceof Expr\BinaryOp\Concat;

        $parent = $node->getAttribute('parent');
        $isKey = $parent instanceof ArrayItem && $parent->key === $node;

        return $isText && ! $isKey && ! $parent instanceof Expr\BinaryOp\Concat;
    }

    /**
     * The words of the text, with an argument such as :number for each value in it.
     */
    private function wordsOf(Node $node): string
    {
        $words = match (true) {
            $node instanceof Scalar\String_, $node instanceof InterpolatedStringPart => $node->value,
            $node instanceof Scalar\InterpolatedString => implode('', array_map($this->wordsOf(...), $node->parts)),
            $node instanceof Expr\BinaryOp\Concat => $this->wordsOf($node->left).$this->wordsOf($node->right),
            default => ':'.$this->argumentName($node),
        };

        return $words;
    }

    /**
     * @return string
     */
    private function argumentName(Node $node): string
    {
        $name = $node->name ?? null;
        $written = $name instanceof Identifier ? $name->toString() : $name;

        if (! is_string($written)) {
            return 'value';
        }

        return implode('_', NameWordSplitter::of($written));
    }

    /**
     * What the text is handed to, past the arrays, ternaries and matches around it.
     */
    private function holderOf(Node $node): Node
    {
        $holder = $node->getAttribute('parent');

        while ($holder instanceof Expr\Ternary || $holder instanceof Expr\Match_ || $holder instanceof MatchArm
            || $holder instanceof Expr\Array_ || $holder instanceof Expr\BinaryOp\Coalesce || $holder instanceof ArrayItem && ! $holder->key instanceof Scalar\String_) {
            $holder = $holder->getAttribute('parent');
        }

        return $holder;
    }

    /**
     * The name the text gets in the code: its key in an array, the parameter it fills, its constant or its method.
     */
    private function nameOf(Node $holder): string
    {
        return match (true) {
            $holder instanceof ArrayItem => $holder->key->value,
            $holder instanceof Const_, $holder instanceof PropertyItem => $holder->name->toString(),
            $holder instanceof Param => (string) $holder->var->name,
            $holder instanceof Arg => $this->parameterOf($holder),
            $holder instanceof Expr\Assign => $this->argumentName($holder->var),
            default => $this->memberAround($holder),
        };
    }

    /**
     * The parameter an argument fills, or the call itself when the project does not declare it.
     */
    private function parameterOf(Arg $argument): string
    {
        if ($argument->name !== null) {
            return $argument->name->toString();
        }

        $call = $argument->getAttribute('parent');
        $position = array_search($argument, $call->args, true);
        $method = $this->methodCalled($call);

        if ($method === null || ! isset($method->params[$position])) {
            return $this->callNameOf($call);
        }

        return (string) $method->params[$position]->var->name;
    }

    /**
     * The method of the project a call runs; null for one the tree does not resolve.
     */
    private function methodCalled(Node $call): Stmt\ClassMethod|null
    {
        $class = $call->class ?? null;

        if (! $class instanceof Name) {
            return null;
        }

        $name = CodebaseTree::resolvedNameOf($class);
        $type = in_array($name, ['self', 'static'], true) ? $this->classAround($call) : $name;

        return $this->tree->methodOf($type, $call instanceof Expr\StaticCall ? $this->callNameOf($call) : '__construct');
    }

    /**
     * @return string
     */
    private function callNameOf(Node $call): string
    {
        $name = $call instanceof Expr\New_ || $call instanceof Attribute ? ($call->class ?? $call->name) : ($call->name ?? null);

        return match (true) {
            $name instanceof Name => $name->getLast(),
            $name instanceof Identifier => $name->toString(),
            default => '',
        };
    }

    /**
     * The method, constant or property around the node.
     */
    private function memberAround(Node $node): string
    {
        while ($node !== null) {
            if ($node instanceof Stmt\ClassMethod || $node instanceof Const_ || $node instanceof PropertyItem) {
                return $node->name->toString();
            }

            $node = $node->getAttribute('parent');
        }

        return '';
    }

    /**
     * The key of the array the text stands in, past the call that takes it, such as the argument a tool describes.
     */
    private function fieldAround(Node $node): string
    {
        $holder = $this->holderOf($node);

        while ($holder instanceof Arg || $holder instanceof Expr\MethodCall || $holder instanceof Expr\StaticCall) {
            $holder = $holder->getAttribute('parent');
        }

        if ($holder instanceof ArrayItem && $holder->key instanceof Scalar\String_) {
            return $holder->key->value;
        }

        return '';
    }

    /**
     * @return string
     */
    private function classAround(Node $node): string
    {
        while ($node !== null) {
            if ($node instanceof Stmt\ClassLike && $node->namespacedName !== null) {
                return $node->namespacedName->toString();
            }

            $node = $node->getAttribute('parent');
        }

        return '';
    }

    /**
     * @return bool
     */
    private function namesText(string $name): bool
    {
        return array_intersect(NameWordSplitter::of($name), self::TEXT_WORDS) !== [];
    }

    /**
     * Whether the words are one word in small letters, which the code gives a meaning to.
     */
    private function isCodeWord(string $words): bool
    {
        return preg_match('/^[^\s\p{Lu}…]+$/u', trim($words)) === 1;
    }

    /**
     * @return bool
     */
    private function hasWords(string $words): bool
    {
        $withoutArguments = (string) preg_replace('/:[a-z_]+/', '', $words);

        return preg_match('/\p{L}{2,}/u', $withoutArguments) === 1;
    }
}
