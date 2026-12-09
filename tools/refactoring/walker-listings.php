<?php

declare(strict_types=1);

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\Ternary;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\RefactoringTool;
use Tools\Refactoring\SourceEdit;

require __DIR__.'/../../vendor/autoload.php';

/**
 * Moves a check's own listing of files onto the file walker: glob(base_path('domain/X/<folder>'), ...) ?: [] becomes
 * DomainFileReader::domainCode() for src and DomainFileReader::domainFolders('<folder>') for any other folder, and any
 * other glob(<pattern>) ?: [] DomainFileReader::pathsMatching(<pattern>), or foldersMatching with GLOB_ONLYDIR, and a
 * new RecursiveIteratorIterator(new RecursiveDirectoryIterator(<folder>, ...)) DomainFileReader::filesUnder(<folder>);
 * a glob with other flags is left for a hand fix, which CodeReadScan lists. Pint drops the imports a walk no longer
 * needs.
 *
 *   php tools/refactoring/walker-listings.php [--apply] <file or folder>...
 */
final class WalkerListingFixer extends RefactoringTool
{
    private const string DOMAIN_PREFIX = 'domain/*/';

    private const string CODE_FOLDER = 'src';

    private const string WALKER = DomainFileReader::class;

    protected function editsOf(ParsedFile $file): array
    {
        $listings = new NodeFinder()->find($file->statements, self::isGlobCall(...));
        $edits = [];

        foreach ($listings as $listing) {
            $call = self::walkerCallFor($file, $listing);

            if ($call === null) {
                $this->leaveForHand($file, "line {$listing->getStartLine()} lists with flags the walker does not take");

                continue;
            }

            $edits[] = SourceEdit::replacing(self::wholeListing($listing), $call);
        }

        $walks = new NodeFinder()->find($file->statements, self::isFolderWalk(...));

        foreach ($walks as $walk) {
            $folder = self::sourceOf($file, self::walkedFolder($walk));
            $edits[] = SourceEdit::replacing($walk, "DomainFileReader::filesUnder({$folder})");
        }

        if ($edits === []) {
            return [];
        }

        return [...$edits, ...$this->importEdits($file, self::WALKER)];
    }

    /**
     * The walker's call that lists what the glob lists; null for a glob with flags the walker does not take.
     */
    private static function walkerCallFor(ParsedFile $file, FuncCall $listing): string|null
    {
        $folder = self::domainFolderOf($listing);

        if ($folder !== null) {
            return self::walkerCall($folder);
        }

        $arguments = $listing->getArgs();
        $flags = $arguments[1]->value ?? null;
        $pattern = self::sourceOf($file, $arguments[0]->value);

        if ($flags === null) {
            return "DomainFileReader::pathsMatching({$pattern})";
        }

        return self::isOnlyFolders($flags) ? "DomainFileReader::foldersMatching({$pattern})" : null;
    }

    private static function sourceOf(ParsedFile $file, Node $node): string
    {
        $start = $node->getStartFilePos();

        return substr($file->code, $start, $node->getEndFilePos() - $start + 1);
    }

    private static function isOnlyFolders(Node|null $flags): bool
    {
        return $flags instanceof ConstFetch && $flags->name->toString() === 'GLOB_ONLYDIR';
    }

    /**
     * Whether the node walks every file under a folder: an iterator over a directory iterator.
     */
    private static function isFolderWalk(Node $node): bool
    {
        if (! $node instanceof New_ || ! self::isClass($node, 'RecursiveIteratorIterator') || count($node->args) !== 1) {
            return false;
        }

        $inner = $node->getArgs()[0]->value;

        return $inner instanceof New_ && self::isClass($inner, 'RecursiveDirectoryIterator');
    }

    private static function isClass(New_ $creation, string $class): bool
    {
        return $creation->class instanceof Name && $creation->class->toString() === $class;
    }

    /**
     * The folder the walk's directory iterator is given.
     */
    private static function walkedFolder(New_ $walk): Node
    {
        $inner = $walk->getArgs()[0]->value;
        assert($inner instanceof New_);

        return $inner->getArgs()[0]->value;
    }

    private static function isGlobCall(Node $node): bool
    {
        return $node instanceof FuncCall && $node->name instanceof Name && $node->name->toString() === 'glob';
    }

    /**
     * The folder inside every domain the glob lists, such as src or tests; null for any other listing.
     */
    private static function domainFolderOf(FuncCall $listing): string|null
    {
        $arguments = $listing->getArgs();
        $pattern = self::basePathPattern($arguments[0] ?? null);

        if ($pattern === null || ! str_starts_with($pattern, self::DOMAIN_PREFIX)) {
            return null;
        }

        $folder = substr($pattern, strlen(self::DOMAIN_PREFIX));
        $isPlainFolder = preg_match('/^[A-Za-z]+(\/[A-Za-z]+)*$/', $folder) === 1;
        $flags = $arguments[1]->value ?? null;
        $listsFolders = $flags === null || self::isOnlyFolders($flags);

        return $isPlainFolder && $listsFolders ? $folder : null;
    }

    /**
     * The path a base_path('...') argument names, written as one string; null for any other argument.
     */
    private static function basePathPattern(Arg|null $argument): string|null
    {
        $call = $argument?->value;

        if (! $call instanceof FuncCall || ! $call->name instanceof Name || $call->name->toString() !== 'base_path') {
            return null;
        }

        $path = $call->getArgs()[0]->value ?? null;

        return $path instanceof String_ ? $path->value : null;
    }

    /**
     * The glob with the ?: [] that turns its false into an empty list, when it has one.
     */
    private static function wholeListing(FuncCall $listing): Node
    {
        $parent = $listing->getAttribute('parent');
        $isEmptyFallback = $parent instanceof Ternary && $parent->if === null && $parent->else instanceof Array_
            && $parent->else->items === [];

        return $isEmptyFallback ? $parent : $listing;
    }

    private static function walkerCall(string $folder): string
    {
        if ($folder === self::CODE_FOLDER) {
            return 'DomainFileReader::domainCode()';
        }

        return "DomainFileReader::domainFolders('{$folder}')";
    }
}

exit(new WalkerListingFixer()->run($argv));
