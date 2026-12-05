<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The public methods of a file that do not read as a short story of named steps: one that nests an array or string
 * function call in another, one that runs past the most statements a story holds, and one that builds a value from a
 * spread of two calls or a ternary choosing between calls. A private method named for what it answers takes the work.
 *
 * @implements FileScan<array{line: int, method: string, fault: string}>
 */
final readonly class PublicMethodStoryScan implements FileScan
{
    /**
     * The most statements a public method's story holds.
     */
    public const int MOST_STATEMENTS = 8;

    /**
     * The starts of the names of PHP's array and string functions.
     */
    private const array LIST_AND_TEXT_FUNCTION_STARTS = ['array_', 'str', 'substr', 'mb_', 'preg_'];

    /**
     * PHP's array and string functions whose names have no shared start.
     */
    private const array LIST_AND_TEXT_FUNCTIONS = [
        'count',
        'explode',
        'implode',
        'in_array',
        'iterator_to_array',
        'lcfirst',
        'ltrim',
        'rtrim',
        'sprintf',
        'trim',
        'ucfirst',
        'ucwords',
    ];

    private const string NESTED_CALL = 'an array or string function call inside another: name the inner value as a local or the whole as a private method';

    private const string LONG_METHOD = 'more statements than a story holds: name the steps as private methods';

    private const string SPREAD_CALLS = 'a value built from a spread of two calls: name the combined value as a private method';

    private const string TERNARY_CALLS = 'a ternary choosing between calls: name the choice as a private method';

    public function key(): string
    {
        return 'public-method-stories-2';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $methods = new NodeFinder()->findInstanceOf($file->statements, ClassMethod::class);
        $stories = array_filter($methods, self::isPublicStory(...));
        $faults = array_map(self::faultsOf(...), $stories);

        return array_merge(...array_values($faults));
    }

    private static function isPublicStory(ClassMethod $method): bool
    {
        return $method->isPublic() && $method->stmts !== null;
    }

    /**
     * @return list<array{line: int, method: string, fault: string}>
     */
    private static function faultsOf(ClassMethod $method): array
    {
        $statements = $method->stmts ?? [];
        $finder = new NodeFinder();
        $nestedCalls = array_filter($finder->findInstanceOf($statements, FuncCall::class), self::holdsListOrTextCall(...));
        $spreads = array_filter($finder->findInstanceOf($statements, Array_::class), self::spreadsTwoCalls(...));
        $ternaries = array_filter($finder->findInstanceOf($statements, Ternary::class), self::choosesBetweenCalls(...));
        $longMethods = count($statements) > self::MOST_STATEMENTS ? [$method] : [];

        return [
            ...self::faultsAt($longMethods, $method, self::LONG_METHOD),
            ...self::faultsAt($nestedCalls, $method, self::NESTED_CALL),
            ...self::faultsAt($spreads, $method, self::SPREAD_CALLS),
            ...self::faultsAt($ternaries, $method, self::TERNARY_CALLS),
        ];
    }

    /**
     * @param  array<int, Node>  $faultyNodes
     * @return list<array{line: int, method: string, fault: string}>
     */
    private static function faultsAt(array $faultyNodes, ClassMethod $method, string $fault): array
    {
        $faults = [];

        foreach ($faultyNodes as $faultyNode) {
            $faults[] = ['line' => $faultyNode->getStartLine(), 'method' => $method->name->toString(), 'fault' => $fault];
        }

        return $faults;
    }

    private static function holdsListOrTextCall(FuncCall $call): bool
    {
        if (! self::isListOrTextCall($call)) {
            return false;
        }

        return array_any($call->getArgs(), self::isListOrTextArgument(...));
    }

    private static function isListOrTextArgument(Arg $argument): bool
    {
        return $argument->value instanceof FuncCall && self::isListOrTextCall($argument->value);
    }

    private static function isListOrTextCall(FuncCall $call): bool
    {
        if (! $call->name instanceof Name || $call->isFirstClassCallable()) {
            return false;
        }

        $name = strtolower($call->name->getLast());

        return in_array($name, self::LIST_AND_TEXT_FUNCTIONS, true) || self::startsLikeListOrTextFunction($name);
    }

    private static function startsLikeListOrTextFunction(string $name): bool
    {
        foreach (self::LIST_AND_TEXT_FUNCTION_STARTS as $start) {
            if (str_starts_with($name, $start)) {
                return true;
            }
        }

        return false;
    }

    private static function spreadsTwoCalls(Array_ $array): bool
    {
        $spreadCalls = array_filter($array->items, self::isSpreadCall(...));

        return count($spreadCalls) >= 2;
    }

    private static function isSpreadCall(ArrayItem $item): bool
    {
        return $item->unpack && $item->value instanceof CallLike;
    }

    private static function choosesBetweenCalls(Ternary $ternary): bool
    {
        return $ternary->if instanceof CallLike && $ternary->else instanceof CallLike;
    }
}
