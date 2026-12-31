<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Override;
use PhpParser\Node;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Expr\BinaryOp\Minus;
use PhpParser\Node\Expr\BinaryOp\Plus;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The lines where code rebuilds a paginator's addresses or metadata by hand: page arithmetic on the current or last
 * page, a url() call given such arithmetic, or an array under a paginator's own keys. ListPagePagerData is the one
 * place that shapes them.
 *
 * @implements FileScan<int>
 */
final readonly class PagerMetadataScan implements FileScan
{
    private const string OWNER = 'app/Deprecated/Http/Pages/ListPage/Data/ListPagePagerData.php';

    private const array PAGE_METHODS = ['currentPage', 'lastPage'];

    private const array PAGER_KEYS = [
        'next_page_url',
        'prev_page_url',
        'first_page_url',
        'last_page_url',
        'last_page',
        'current_page',
    ];

    #[Override]
    public function key(): string
    {
        return 'pager-metadata-1';
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (str_ends_with($file->path, self::OWNER)) {
            return [];
        }

        $arithmetic = NodeIndex::findOfTypes(
            $file->statements,
            [Node\Expr\BinaryOp\Plus::class, Node\Expr\BinaryOp\Minus::class],
            self::isPageArithmetic(...),
        );
        $urls = NodeIndex::findOfTypes($file->statements, [Node\Expr\MethodCall::class], self::isUrlOfArithmetic(...));
        $items = NodeIndex::findOfTypes($file->statements, [Node\ArrayItem::class], self::isPagerKey(...));

        $lines = array_map(fn ($node) => $node->getStartLine(), [...$arithmetic, ...$urls, ...$items]);
        $lines = array_values(array_unique($lines));

        sort($lines);

        return $lines;
    }

    private static function isPageArithmetic(mixed $node): bool
    {
        return ($node instanceof Plus || $node instanceof Minus)
            && (self::isPageCall($node->left) || self::isPageCall($node->right));
    }

    private static function isPageCall(mixed $node): bool
    {
        return $node instanceof MethodCall
            && $node->name instanceof Identifier
            && in_array($node->name->toString(), self::PAGE_METHODS, true);
    }

    private static function isUrlOfArithmetic(mixed $node): bool
    {
        if (! $node instanceof MethodCall || ! $node->name instanceof Identifier || $node->name->toString() !== 'url') {
            return false;
        }

        $inside = NodeIndex::find($node->getArgs(), fn ($found) => $found instanceof Plus || $found instanceof Minus);

        return $inside !== [];
    }

    private static function isPagerKey(mixed $node): bool
    {
        return $node instanceof ArrayItem
            && $node->key instanceof String_
            && in_array($node->key->value, self::PAGER_KEYS, true);
    }
}
