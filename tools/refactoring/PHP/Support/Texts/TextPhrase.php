<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Texts;

use App\Engine\Options\Option;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Identifier;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Scalar;
use PhpParser\PrettyPrinter\Standard;
use Tests\Architecture\Support\NameWordSplitter;

/**
 * The words of a text in PHP, with an argument such as :number for each value the code puts in it.
 */
final class TextPhrase
{
    /**
     * The names that say nothing about the value, which is then named after what it is read from.
     */
    private const array SILENT_NAMES = [
        'get_name',
        'get_or_else',
        'key',
        'name',
        'text',
        'to_string',
        'value',
    ];

    /**
     * The words of the text, in the order the code holds them.
     */
    public string $words {
        get => implode($this->pieces);
    }

    /**
     * The pieces of the words: each written part, and an argument for each value.
     *
     * @var list<string>
     */
    private array $pieces = [];

    /**
     * The value of each argument, by its name.
     *
     * @var array<string, Expr>
     */
    public private(set) array $arguments = [];

    /**
     * The phrase a string, a string with values in it, or joined strings make.
     */
    public static function of(Node $node): self
    {
        $phrase = new self();

        $phrase->add($node);

        return $phrase;
    }

    /**
     * The name a value gets by what it is written as.
     */
    public static function nameOf(Node $node): string
    {
        $name = $node->name ?? null;
        $written = $name instanceof Identifier ? $name->toString() : $name;

        if (! is_string($written)) {
            return 'value';
        }

        return implode('_', NameWordSplitter::of($written));
    }

    /**
     * Adds the words of the node.
     */
    private function add(Node $node): void
    {
        if ($node instanceof Scalar\String_ || $node instanceof InterpolatedStringPart) {
            $this->pieces[] = $node->value;
        } elseif ($node instanceof Scalar\InterpolatedString) {
            array_walk($node->parts, $this->add(...));
        } elseif ($node instanceof Expr\BinaryOp\Concat) {
            $this->add($node->left);
            $this->add($node->right);
        } elseif ($node instanceof Expr) {
            $this->pieces[] = ':'.$this->argumentFor($node);
        }
    }

    /**
     * The name of the argument that stands for the value, the same one for the same value.
     */
    private function argumentFor(Expr $value): string
    {
        $owner = Option::fromValue($value->var ?? null)->filter(static fn (mixed $var): bool => $var instanceof Node);
        $ownerName = $owner->map(self::nameOf(...));
        $short = self::nameOf($value);
        $isSilent = in_array($short, self::SILENT_NAMES, true);
        $name = $isSilent ? $ownerName->filter(self::namesOwner(...))->getOrElse($short) : $short;

        if ($this->isFree($name, $value)) {
            return $this->keep($name, $value);
        }

        $long = $ownerName->map(static fn (string $owned): string => "{$owned}_{$short}")->getOrElse("_{$short}");
        $number = 2;

        while (! $this->isFree($long, $value)) {
            $long = "{$name}_{$number}";
            $number++;
        }

        return $this->keep($long, $value);
    }

    /**
     * Whether the name of a value's owner says what the value is, which this, value and an empty name do not.
     */
    private static function namesOwner(string $ownerName): bool
    {
        return Option::fromValue($ownerName)->isDefined() && ! in_array($ownerName, ['this', 'value'], true);
    }

    /**
     * Whether no other value has the name.
     */
    private function isFree(string $name, Expr $value): bool
    {
        $printer = new Standard();

        return ! isset($this->arguments[$name]) || $printer->prettyPrintExpr($this->arguments[$name]) === $printer->prettyPrintExpr($value);
    }

    /**
     * Keeps the value under the name, and gives the name back.
     */
    private function keep(string $name, Expr $value): string
    {
        $this->arguments[$name] = $value;

        return $name;
    }
}
