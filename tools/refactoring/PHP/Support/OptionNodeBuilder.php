<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\BinaryOp\Coalesce;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Match_;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\MatchArm;
use PhpParser\Node\Name;
use PhpParser\Node\Name\FullyQualified;
use Tests\Architecture\Support\BlankStringReader;

/**
 * Builds the nodes of an Option of a text: the Option a text with a blank fallback stands for, new Some(), new None()
 * and Option::fromValue(), each named by the short name of its class.
 */
final class OptionNodeBuilder
{
    /**
     * The classes the built nodes name by their short names, which the file imports.
     */
    public const array CLASSES = [
        Option::class,
        Some::class,
        None::class,
    ];

    /**
     * The method of an Option that gives its text, or the fallback when it is empty.
     */
    private const string OR_ELSE = 'getorelse';

    /**
     * The Option the text stands for: a blank string is new None(), a fallback to a blank string is the Option of the
     * value before it, a ternary or a match gives the Option of each branch, and any other text goes into new Some().
     */
    public static function optionOf(Expr $text): Expr
    {
        return match (true) {
            BlankStringReader::isBlank($text) => self::none(),
            $text instanceof Coalesce && self::isOptionFallback($text) => self::optionOfValue($text->left),
            $text instanceof MethodCall && self::isBlankOrElse($text) => $text->var,
            $text instanceof Ternary && self::hasBlankBranch($text) => self::ternaryOf($text),
            $text instanceof Match_ && self::hasBlankFallback($text) => self::matchOf($text),
            default => self::some($text),
        };
    }

    /**
     * Whether the text gives a blank string where its value is missing, in a shape an Option takes over: a blank string
     * itself, a fallback to one after a call or a read of an array, the text of an Option or a blank string, or a ternary
     * or a match with such a branch.
     */
    public static function hasBlankFallback(Expr $text): bool
    {
        return match (true) {
            BlankStringReader::isBlank($text) => true,
            $text instanceof Coalesce => self::isOptionFallback($text),
            $text instanceof MethodCall => self::isBlankOrElse($text),
            $text instanceof Ternary => self::hasBlankBranch($text),
            $text instanceof Match_ => array_any($text->arms, self::hasBlankArm(...)),
            default => false,
        };
    }

    /**
     * Whether a text the built Option holds still falls back to a blank string, which the Option would hold in place of
     * a missing text: a fallback the Option could not take over.
     */
    public static function leavesBlank(Expr $option): bool
    {
        $texts = TreeFile::findIn($option, self::isBuiltSome(...));

        return array_any($texts, self::holdsBlankFallback(...));
    }

    /**
     * A new Some() of the value.
     */
    public static function some(Expr $value): New_
    {
        return new New_(self::nameOf(Some::class), [new Arg($value)]);
    }

    /**
     * A new None().
     */
    public static function none(): New_
    {
        return new New_(self::nameOf(None::class));
    }

    /**
     * Option::fromValue() of the value, empty when it is null.
     */
    public static function fromValue(Expr $value): StaticCall
    {
        return new StaticCall(self::nameOf(Option::class), 'fromValue', [new Arg($value)]);
    }

    /**
     * Option::fromText() of the text, empty when it is null or has no characters.
     */
    public static function fromText(Expr $text): StaticCall
    {
        return new StaticCall(self::nameOf(Option::class), 'fromText', [new Arg($text)]);
    }

    /**
     * The type Option, as a declaration writes it.
     */
    public static function optionType(): Name
    {
        return self::nameOf(Option::class);
    }

    /**
     * The Option classes the node and its children name.
     *
     * @param  Node  $node
     * @return list<string>
     */
    public static function classesIn(Node $node): array
    {
        $names = TreeFile::findIn($node, self::isOptionName(...));

        return array_values(array_unique(array_map(self::resolvedNameOf(...), $names)));
    }

    /**
     * Whether the fallback gives a blank string after a value whose Option reads it the same way: a call, which the
     * fallback leaves to run as it is, or a key of an array held in a local or a property of the object.
     */
    private static function isOptionFallback(Coalesce $fallback): bool
    {
        $value = $fallback->left;

        return BlankStringReader::isBlank($fallback->right) && (self::isCall($value) || self::isArrayRead($value));
    }

    /**
     * Whether the value is a call of a function or a method.
     */
    private static function isCall(Expr $value): bool
    {
        return $value instanceof FuncCall || $value instanceof MethodCall || $value instanceof NullsafeMethodCall || $value instanceof StaticCall;
    }

    /**
     * Whether the value reads a key of an array held in a local or in a property of the object.
     */
    private static function isArrayRead(Expr $value): bool
    {
        if (! $value instanceof ArrayDimFetch || $value->dim === null) {
            return false;
        }

        $array = $value->var;
        $isLocal = $array instanceof Variable && is_string($array->name);
        $isOwnProperty = $array instanceof PropertyFetch && $array->var instanceof Variable && $array->var->name === 'this';

        return $isLocal || $isOwnProperty;
    }

    /**
     * The Option of a text a blank fallback reads, empty also for a text without characters: of the key of the array it
     * reads, else of the text the call gives.
     */
    private static function optionOfValue(Expr $value): StaticCall
    {
        if ($value instanceof ArrayDimFetch && $value->dim !== null) {
            $arguments = [
                new Arg($value->var),
                new Arg($value->dim),
            ];

            return new StaticCall(self::nameOf(Option::class), 'fromArraysText', $arguments);
        }

        return self::fromText($value);
    }

    /**
     * Whether the node is a new Some() this builder wrote.
     */
    private static function isBuiltSome(Node $node): bool
    {
        $class = $node instanceof New_ ? $node->class : null;
        $resolved = $class instanceof Name ? $class->getAttribute('resolvedName') : null;

        return $resolved instanceof Name && $resolved->toString() === Some::class;
    }

    /**
     * Whether the text the new Some() holds gives a blank string where its value is missing.
     */
    private static function holdsBlankFallback(New_ $some): bool
    {
        $argument = $some->args[0] ?? null;

        return $argument instanceof Arg && self::givesBlank($argument->value);
    }

    /**
     * Whether the text gives a blank string where its value is missing, in any shape: a blank string, a fallback to one,
     * or a ternary or a match with such a branch.
     */
    private static function givesBlank(Expr $text): bool
    {
        return match (true) {
            $text instanceof Coalesce => BlankStringReader::isBlank($text->right),
            $text instanceof Ternary => self::hasBlankValue($text),
            $text instanceof Match_ => array_any($text->arms, self::armGivesBlank(...)),
            default => BlankStringReader::isBlank($text),
        };
    }

    /**
     * Whether a value the ternary gives is a blank string or a fallback to one; a short ternary gives its condition
     * only when that holds a text.
     */
    private static function hasBlankValue(Ternary $ternary): bool
    {
        $isIfBlank = $ternary->if !== null && self::givesBlank($ternary->if);

        return $isIfBlank || self::givesBlank($ternary->else);
    }

    /**
     * Whether the arm gives a blank string or a fallback to one.
     */
    private static function armGivesBlank(MatchArm $arm): bool
    {
        return self::givesBlank($arm->body);
    }

    /**
     * Whether the call is getOrElse() of an Option with a blank string as its one argument.
     */
    private static function isBlankOrElse(MethodCall $call): bool
    {
        $arguments = $call->args;
        $isOrElse = $call->name instanceof Identifier && $call->name->toLowerString() === self::OR_ELSE;

        return $isOrElse && count($arguments) === 1 && $arguments[0] instanceof Arg && BlankStringReader::isBlank($arguments[0]->value);
    }

    /**
     * Whether a branch of the full ternary gives a blank string where its value is missing.
     */
    private static function hasBlankBranch(Ternary $ternary): bool
    {
        if ($ternary->if === null) {
            return false;
        }

        return self::hasBlankFallback($ternary->if) || self::hasBlankFallback($ternary->else);
    }

    /**
     * Whether the arm gives a blank string where its value is missing.
     */
    private static function hasBlankArm(MatchArm $arm): bool
    {
        return self::hasBlankFallback($arm->body);
    }

    /**
     * The ternary with the Option of each branch.
     */
    private static function ternaryOf(Ternary $ternary): Ternary
    {
        /** @var Expr $if */
        $if = $ternary->if;

        return new Ternary($ternary->cond, self::optionOf($if), self::optionOf($ternary->else), $ternary->getAttributes());
    }

    /**
     * The match with the Option of each arm.
     */
    private static function matchOf(Match_ $match): Match_
    {
        return new Match_($match->cond, array_map(self::armOf(...), $match->arms), $match->getAttributes());
    }

    /**
     * The arm with the Option of its value.
     */
    private static function armOf(MatchArm $arm): MatchArm
    {
        return new MatchArm($arm->conds, self::optionOf($arm->body), $arm->getAttributes());
    }

    /**
     * The short name of the class, resolved to the class.
     */
    private static function nameOf(string $class): Name
    {
        $short = ClassNameText::shortName($class);

        return new Name($short, ['resolvedName' => new FullyQualified($class)]);
    }

    /**
     * Whether the node is a name this builder writes, of one of the Option classes.
     */
    private static function isOptionName(Node $node): bool
    {
        $resolved = $node instanceof Name ? $node->getAttribute('resolvedName') : null;

        return $resolved instanceof Name && in_array($resolved->toString(), self::CLASSES, true);
    }

    /**
     * The class the name stands for.
     */
    private static function resolvedNameOf(Name $name): string
    {
        return $name->getAttribute('resolvedName')->toString();
    }
}
