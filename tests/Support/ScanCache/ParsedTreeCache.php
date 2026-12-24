<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

use PhpParser\Error;
use PhpParser\Node;
use PhpParser\Node\Stmt;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\NodeVisitor\ParentConnectingVisitor;
use PhpParser\ParserFactory;
use Tests\Support\ScanCache\Exceptions\ParsedTwice;
use Tests\Support\ScanCache\Exceptions\ParseFailed;

/**
 * The one place a PHP file of this project is parsed: each file's tree is kept on Redis, in the store the scan facts
 * share, keyed by its path in its checkout and its code, so every scan, test, refactor tool, parallel worker, checkout and container reads the
 * tree made once; parsing code any process parsed before, while its tree is kept, throws ParsedTwice.
 */
final class ParsedTreeCache
{
    /**
     * The start of a tree's key; the rest is the file's fingerprint, so two checkouts with another version of one file each
     * keep their own tree.
     */
    private const string KEY_PREFIX = 'tree:';

    /**
     * The start of the mark a parse leaves in the shared store, by the file's fingerprint, so no process parses the same
     * version of the file again.
     */
    private const string PARSED_PREFIX = 'parsed:';

    /**
     * How long a tree is kept: a tree of code that no longer exists drops out by itself.
     */
    private const int TREE_SECONDS = 24 * 3600;

    /**
     * How many trees are looked up together.
     */
    private const int FILES_PER_LOOKUP = 1000;

    /**
     * The content hashes this process parsed.
     *
     * @var array<string, true>
     */
    private static array $parsed = [];

    private static int $parseCount = 0;

    /**
     * The file's tree with every name resolved and every node linked to its parent, as the architecture scans read it.
     *
     * @param  string  $path
     * @param  string  $code
     * @return list<Node>
     */
    public static function of(string $path, string $code): array
    {
        $traverser = new NodeTraverser(new NameResolver(), new ParentConnectingVisitor());

        return array_values($traverser->traverse(self::raw($path, $code)));
    }

    /**
     * The file's tree with names kept as written and each full name noted beside them as resolvedName, every
     * declaration knowing its namespacedName, as the refactoring tools read it.
     *
     * @param  string  $path
     * @param  string  $code
     * @return list<Node>
     */
    public static function written(string $path, string $code): array
    {
        $traverser = new NodeTraverser(new NameResolver(null, ['replaceNodes' => false]), new ParentConnectingVisitor());

        return array_values($traverser->traverse(self::raw($path, $code)));
    }

    /**
     * The tree of code a test made from a file, such as what a tool changed it into: parsed on its own, never kept and
     * never counted as a second parse of the file the project holds.
     *
     * @param  string  $path
     * @param  string  $code
     * @return list<Node>
     */
    public static function scratch(string $path, string $code): array
    {
        $traverser = new NodeTraverser(new NameResolver(), new ParentConnectingVisitor());

        return array_values($traverser->traverse(self::parse($path, $code)));
    }

    /**
     * The file's tree as the parser made it, before any visitor, for a reader that resolves it its own way.
     *
     * @param  string  $path
     * @param  string  $code
     * @return list<Stmt>
     */
    public static function raw(string $path, string $code): array
    {
        $digest = FileFingerprint::ofFileCode($path, $code);

        // Without Redis a process keeps no trees: it parses what it reads, as nothing else would share them.
        if (! FactCache::isShared()) {
            return self::parse($path, $code);
        }

        $key = self::KEY_PREFIX.$digest;
        $treeRead = microtime(true);
        $cached = FactCache::repository()->get($key);

        WalkTimer::add('cached tree reads', $treeRead);

        if (is_array($cached)) {
            /**
             * @var list<Stmt> $cached
             */
            return $cached;
        }

        $parsedMark = self::PARSED_PREFIX.$digest;
        $isParsedBefore = isset(self::$parsed[$digest]) || FactCache::repository()->has($parsedMark);

        if ($isParsedBefore) {
            return self::treeStoredSince($key) ?? throw ParsedTwice::for($path);
        }

        self::$parseCount++;

        $parsed = microtime(true);
        $statements = self::parse($path, $code);

        WalkTimer::add('tree parses', $parsed);

        // A file counts as read only once it parsed: one that failed may be read again after it is fixed.
        self::$parsed[$digest] = true;

        $treeWrite = microtime(true);

        FactCache::repository()->put($key, $statements, self::TREE_SECONDS);

        // The mark follows the tree, so another process that sees the mark finds the tree.
        FactCache::repository()->put($parsedMark, true, self::TREE_SECONDS);
        FactCache::useFileVersion($digest);

        WalkTimer::add('cached tree writes', $treeWrite);

        return $statements;
    }

    /**
     * The keys of what is kept of a version of a file: its tree and the mark of its parse.
     *
     * @return list<string>
     */
    public static function keysOf(string $digest): array
    {
        return [self::KEY_PREFIX.$digest, self::PARSED_PREFIX.$digest];
    }

    /**
     * The tree another process, such as a run of another checkout, stored after this one looked for it.
     *
     * @return list<Stmt>|null
     */
    private static function treeStoredSince(string $key): array|null
    {
        $tree = FactCache::repository()->get($key);

        if (! is_array($tree)) {
            return null;
        }

        /**
         * @var list<Stmt> $tree
         */
        return $tree;
    }

    /**
     * Parses each file whose tree is not kept yet and keeps it, so every process that starts after this only reads.
     *
     * @param  array<string, string>  $codes  each file's code by its path
     * @return int how many files it parsed
     */
    public static function index(array $codes): int
    {
        if (! FactCache::isShared()) {
            return 0;
        }

        $before = self::$parseCount;

        foreach (array_chunk($codes, self::FILES_PER_LOOKUP, true) as $chunk) {
            $paths = array_keys($chunk);
            $digests = array_map(FileFingerprint::ofFileCode(...), $paths, array_values($chunk));
            $keys = array_map(static fn (string $digest): string => self::KEY_PREFIX.$digest, $digests);

            foreach (FactCache::areKept($keys) as $place => $isKept) {
                if (! $isKept) {
                    self::raw($paths[$place], $chunk[$paths[$place]]);
                }
            }
        }

        return self::$parseCount - $before;
    }

    /**
     * How many files this process parsed, for the test that proves a tree is made once.
     */
    public static function parseCount(): int
    {
        return self::$parseCount;
    }

    /**
     * @param  string  $path
     * @param  string  $code
     * @return list<Stmt>
     */
    private static function parse(string $path, string $code): array
    {
        try {
            $statements = new ParserFactory()->createForNewestSupportedVersion()->parse($code);
        } catch (Error $error) {
            throw ParseFailed::for($path, $error);
        }

        if ($statements === null) {
            throw ParseFailed::unreadable($path);
        }

        return array_values($statements);
    }
}
