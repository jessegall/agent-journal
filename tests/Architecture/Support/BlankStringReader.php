<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Illuminate\Support\Str;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Const_;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\AssignOp;
use PhpParser\Node\Expr\BinaryOp;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Expr\Yield_;
use PhpParser\Node\MatchArm;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use PhpParser\Node\PropertyItem;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\StaticVar;
use PhpParser\Node\Stmt\EnumCase;
use PhpParser\Node\Stmt\Return_;
use Tests\Support\ScanCache\NodeIndex;

/**
 * Finds each blank string literal and the place it stands in, and says which files of the project may hold none.
 */
final class BlankStringReader
{
    /**
     * The folders of the project whose code holds no blank string.
     */
    public const array FOLDERS = [
        'app',
        'domain',
        'tools',
    ];

    /**
     * The folders inside them whose files may hold one: tests, language files and config.
     */
    private const array LEFT_FOLDERS = [
        '/tests/',
        '/lang/',
        '/config/',
    ];

    /**
     * The folder of the fixtures, whose files are judged as code wherever they stand.
     */
    private const string FIXTURES = '/tests/Fixtures/';

    /**
     * The functions whose first argument is the glue between the pieces they join.
     */
    private const array JOINS = [
        'implode',
        'join',
    ];

    /**
     * The place a literal stands in, by the kind of the node that holds it, for the places one kind says.
     */
    private const array PLACES = [
        BinaryOp\Identical::class => BlankStringPlace::Comparison,
        BinaryOp\NotIdentical::class => BlankStringPlace::Comparison,
        BinaryOp\Equal::class => BlankStringPlace::Comparison,
        BinaryOp\NotEqual::class => BlankStringPlace::Comparison,
        BinaryOp\Smaller::class => BlankStringPlace::Comparison,
        BinaryOp\SmallerOrEqual::class => BlankStringPlace::Comparison,
        BinaryOp\Greater::class => BlankStringPlace::Comparison,
        BinaryOp\GreaterOrEqual::class => BlankStringPlace::Comparison,
        BinaryOp\Spaceship::class => BlankStringPlace::Comparison,
        BinaryOp\Coalesce::class => BlankStringPlace::Fallback,
        AssignOp\Coalesce::class => BlankStringPlace::Fallback,
        Ternary::class => BlankStringPlace::Fallback,
        BinaryOp\Concat::class => BlankStringPlace::Concatenation,
        AssignOp\Concat::class => BlankStringPlace::Concatenation,
        Return_::class => BlankStringPlace::Returned,
        ArrowFunction::class => BlankStringPlace::Returned,
        Yield_::class => BlankStringPlace::Returned,
        Assign::class => BlankStringPlace::Assignment,
        StaticVar::class => BlankStringPlace::Assignment,
        PropertyItem::class => BlankStringPlace::PropertyDefault,
        Const_::class => BlankStringPlace::Constant,
        EnumCase::class => BlankStringPlace::EnumCase,
    ];

    /**
     * Every blank string literal in the nodes, with its place.
     *
     * @param  Node|array<Node>  $nodes
     * @return list<BlankString>
     */
    public static function blanksIn(Node|array $nodes): array
    {
        $blanks = array_filter(NodeIndex::findInstanceOf($nodes, String_::class), self::isBlank(...));

        return array_values(array_map(self::blankOf(...), $blanks));
    }

    /**
     * The literal with the place it stands in, read from the node that holds it.
     */
    public static function blankOf(String_ $literal): BlankString
    {
        return new BlankString($literal, self::placeOf($literal));
    }

    /**
     * Whether the node is a string literal with nothing in it.
     */
    public static function isBlank(Node $node): bool
    {
        return $node instanceof String_ && $node->value === '';
    }

    /**
     * Whether the file is code that holds no blank string: under one of the folders and in none of the folders left
     * out, a fixture wherever it stands.
     */
    public static function isJudged(string $path, string $root): bool
    {
        $isFixture = str_contains($path, self::FIXTURES);
        $rootFolder = "{$root}/";
        $inside = $isFixture ? Str::after($path, self::FIXTURES) : Str::after($path, $rootFolder);
        $isCode = $isFixture || in_array(Str::before($inside, '/'), self::FOLDERS, true);

        return $isCode && self::isOutsideLeftFolders("/{$inside}");
    }

    /**
     * Whether the path lies in none of the folders whose files may hold a blank string.
     */
    private static function isOutsideLeftFolders(string $path): bool
    {
        return array_all(self::LEFT_FOLDERS, static fn (string $folder): bool => ! str_contains($path, $folder));
    }

    /**
     * Where the literal stands, read from the node that holds it.
     */
    private static function placeOf(String_ $literal): BlankStringPlace
    {
        $parent = $literal->getAttribute('parent');

        return match (true) {
            $parent instanceof Param => self::defaultPlaceOf($parent),
            $parent instanceof ArrayItem => self::arrayPlaceOf($parent, $literal),
            $parent instanceof Arg => self::argumentPlaceOf($parent),
            $parent instanceof MatchArm => self::armPlaceOf($parent, $literal),
            default => self::expressionPlaceOf($parent),
        };
    }

    /**
     * A property's default for a promoted parameter, a parameter's for any other.
     */
    private static function defaultPlaceOf(Param $parameter): BlankStringPlace
    {
        if ($parameter->isPromoted()) {
            return BlankStringPlace::PropertyDefault;
        }

        return BlankStringPlace::ParameterDefault;
    }

    /**
     * An array's key or one of its items.
     */
    private static function arrayPlaceOf(ArrayItem $item, String_ $literal): BlankStringPlace
    {
        if ($item->key === $literal) {
            return BlankStringPlace::ArrayKey;
        }

        return BlankStringPlace::ArrayItem;
    }

    /**
     * The glue of implode or join, or any other argument.
     */
    private static function argumentPlaceOf(Arg $argument): BlankStringPlace
    {
        if (self::isGlue($argument)) {
            return BlankStringPlace::ImplodeGlue;
        }

        return BlankStringPlace::Argument;
    }

    /**
     * A value a match arm compares with, or the value it gives.
     */
    private static function armPlaceOf(MatchArm $arm, String_ $literal): BlankStringPlace
    {
        if ($arm->body === $literal) {
            return BlankStringPlace::Fallback;
        }

        return BlankStringPlace::Comparison;
    }

    /**
     * The place the kind of the holding node says, or other for a kind none says.
     */
    private static function expressionPlaceOf(Node|null $parent): BlankStringPlace
    {
        foreach (self::PLACES as $type => $place) {
            if ($parent instanceof $type) {
                return $place;
            }
        }

        return BlankStringPlace::Other;
    }

    /**
     * Whether the argument is the first of the two plain arguments of implode or join, which leaving it out keeps the
     * same.
     */
    private static function isGlue(Arg $argument): bool
    {
        $call = $argument->getAttribute('parent');
        $isJoin = $call instanceof FuncCall && $call->name instanceof Name && in_array($call->name->toLowerString(), self::JOINS, true);

        return $isJoin && count($call->args) === 2 && $call->args[0] === $argument && self::arePlain($call->args);
    }

    /**
     * Whether every argument is given by its place, none by name or spread.
     *
     * @param  array<Node>  $arguments
     * @return bool
     */
    private static function arePlain(array $arguments): bool
    {
        return array_all($arguments, static fn (Node $argument): bool => $argument instanceof Arg && $argument->name === null && ! $argument->unpack);
    }
}
