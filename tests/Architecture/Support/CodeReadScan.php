<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Cast;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\Do_;
use PhpParser\Node\Stmt\For_;
use PhpParser\Node\Stmt\Foreach_;
use PhpParser\Node\Stmt\While_;
use PhpParser\Node\UseItem;
use PhpParser\NodeFinder;
use Tests\Support\ScanCache\DependentFileScan;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\ScanCache\ParsedTreeCache;

/**
 * The places an architecture test, check or refactoring tool reads the project's code itself instead of through the
 * file walker and its shared trees: it lists files or folders, uses PHP's reflection, builds a parser or a traverser,
 * parses or tokenizes file after file in a loop or a callback, searches code as text with a regular expression or
 * str_contains, or writes PHP from a text template.
 *
 * @implements FileScan<array{line: int, read: string}>
 */
final readonly class CodeReadScan implements FileScan
{
    /**
     * PHP's functions that tokenize PHP: a scan when they run file after file.
     */
    private const array TOKENIZING_FUNCTIONS = ['token_get_all'];

    /**
     * The classes that build a parser past the shared trees, wherever they are used.
     */
    private const array PARSER_CLASSES = ['PhpParser\ParserFactory', 'PhpParser\NodeTraverser'];

    /**
     * The functions that list the files of a folder.
     */
    private const array LISTING_FUNCTIONS = ['glob', 'scandir', 'opendir', 'readdir'];

    /**
     * The classes that walk a folder, wherever they are used.
     */
    private const array LISTING_CLASSES = [
        'RecursiveDirectoryIterator',
        'DirectoryIterator',
        'FilesystemIterator',
        'GlobIterator',
        'Symfony\Component\Finder\Finder',
    ];

    /**
     * The methods of Laravel's File facade that list a folder.
     */
    private const array LISTING_FILE_METHODS = ['allFiles', 'files', 'directories', 'glob'];

    private const string FILE_FACADE = 'Illuminate\Support\Facades\File';

    /**
     * The namespace of the project's own reflection helpers; PHP's own classes start with Reflection.
     */
    private const string PROJECT_REFLECTION = 'App\Support\Reflection\\';

    private const string PHP_REFLECTION = 'Reflection';

    /**
     * What a finding of a text template holding PHP source is called.
     */
    public const string PHP_TEMPLATE = 'php template';

    /**
     * The functions that search a text, each with the position of the text it searches.
     */
    private const array TEXT_SEARCHES = [
        'preg_match' => 1,
        'preg_match_all' => 1,
        'preg_replace' => 2,
        'preg_replace_callback' => 2,
        'preg_split' => 1,
        'str_contains' => 0,
    ];

    /**
     * The names of a value that holds a file's code.
     */
    private const array CODE_NAMES = ['code', 'source', 'contents', 'content', 'php'];

    /**
     * What a text template holding PHP source starts or holds.
     */
    private const array PHP_SOURCE_MARKS = ['<?php', 'declare(strict_types'];

    /**
     * The classes that parse or tokenize one file: a scan when they run file after file, unless they read code
     * written in the test itself.
     */
    private const array FILE_PARSING_CLASSES = ['PhpToken', ParsedFile::class, ParsedTreeCache::class];

    /**
     * The interfaces of a scan ScanCache runs on a file whose findings it does not keep yet.
     */
    private const array SCAN_INTERFACES = [FileScan::class, DependentFileScan::class];

    public function key(): string
    {
        return 'code-reads-6';
    }

    public function resultsIn(ParsedFile $file): array
    {
        $reads = new NodeFinder()->find($file->statements, self::readsCode(...));
        $uncached = array_filter($reads, self::isOutsideFileScan(...));

        return array_values(array_map(self::findingAt(...), $uncached));
    }

    private static function readsCode(Node $node): bool
    {
        if ($node instanceof FuncCall && $node->name instanceof Name) {
            return self::isReadingFunction($node);
        }

        if (($node instanceof New_ || $node instanceof StaticCall) && $node->class instanceof Name) {
            return self::isReadingClass($node);
        }

        if ($node instanceof Name) {
            return self::isReflection($node);
        }

        return self::isPhpTemplate($node);
    }

    private static function isReadingFunction(FuncCall $call): bool
    {
        $name = strtolower(self::functionName($call));

        if (in_array($name, self::LISTING_FUNCTIONS, true)) {
            return true;
        }

        if (array_key_exists($name, self::TEXT_SEARCHES)) {
            return self::searchesCode($call, self::TEXT_SEARCHES[$name]);
        }

        return in_array($name, self::TOKENIZING_FUNCTIONS, true) && self::isRepeated($call);
    }

    private static function isReadingClass(New_|StaticCall $use): bool
    {
        $class = self::className($use);

        if (in_array($class, [...self::PARSER_CLASSES, ...self::LISTING_CLASSES], true)) {
            return true;
        }

        if ($use instanceof StaticCall && $class === self::FILE_FACADE) {
            return self::isListingMethod($use);
        }

        $isParsingFiles = in_array($class, self::FILE_PARSING_CLASSES, true);

        return $isParsingFiles && self::isRepeated($use) && ! self::parsesWrittenCode($use);
    }

    private static function isListingMethod(StaticCall $call): bool
    {
        return $call->name instanceof Identifier && in_array($call->name->toString(), self::LISTING_FILE_METHODS, true);
    }

    /**
     * Whether the name is one of PHP's reflection classes or the project's reflection helpers, outside an import.
     */
    private static function isReflection(Name $name): bool
    {
        if ($name->getAttribute('parent') instanceof UseItem) {
            return false;
        }

        $class = $name->toString();
        $isPhpReflection = str_starts_with($class, self::PHP_REFLECTION) && ! str_contains($class, '\\');

        return $isPhpReflection || str_starts_with($class, self::PROJECT_REFLECTION);
    }

    /**
     * Whether the search runs over a file's code: its text is a value named for code or a file read whole.
     */
    private static function searchesCode(FuncCall $call, int $position): bool
    {
        $text = $call->getArgs()[$position]->value ?? null;

        while ($text instanceof Cast) {
            $text = $text->expr;
        }

        if ($text instanceof FuncCall) {
            return self::functionName($text) === 'file_get_contents';
        }

        return in_array(self::valueName($text), self::CODE_NAMES, true);
    }

    private static function valueName(Node|null $value): string
    {
        if (($value instanceof Variable || $value instanceof PropertyFetch) && is_string($value->name)) {
            return strtolower($value->name);
        }

        if ($value instanceof PropertyFetch && $value->name instanceof Identifier) {
            return strtolower($value->name->toString());
        }

        return '';
    }

    /**
     * Whether the node is a heredoc or nowdoc that holds PHP source.
     */
    private static function isPhpTemplate(Node $node): bool
    {
        if ($node instanceof String_ && self::isDocString($node->getAttribute('kind'))) {
            return self::holdsPhpSource($node->value);
        }

        if ($node instanceof InterpolatedString && $node->getAttribute('kind') === String_::KIND_HEREDOC) {
            $parts = array_filter($node->parts, fn (Node $part) => $part instanceof InterpolatedStringPart);
            $text = implode('', array_map(fn (InterpolatedStringPart $part) => $part->value, $parts));

            return self::holdsPhpSource($text);
        }

        return false;
    }

    private static function isDocString(mixed $kind): bool
    {
        return $kind === String_::KIND_HEREDOC || $kind === String_::KIND_NOWDOC;
    }

    private static function holdsPhpSource(string $text): bool
    {
        return array_any(self::PHP_SOURCE_MARKS, fn (string $mark) => str_contains($text, $mark));
    }

    /**
     * Whether the call runs inside a loop or a callback, so once for each of many files.
     */
    private static function isRepeated(Node $call): bool
    {
        $child = $call;
        $node = $call->getAttribute('parent');

        while ($node instanceof Node && ! $node instanceof Class_) {
            if (self::isRepeating($node) && ! self::isListOfLoop($child, $node)) {
                return true;
            }

            $child = $node;
            $node = $node->getAttribute('parent');
        }

        return false;
    }

    /**
     * Whether the node is the list a foreach goes through, which is worked out once before the loop runs.
     */
    private static function isListOfLoop(Node $child, Node $loop): bool
    {
        return $loop instanceof Foreach_ && $loop->expr === $child;
    }

    private static function isRepeating(Node $node): bool
    {
        $isLoop = $node instanceof Foreach_ || $node instanceof For_ || $node instanceof While_ || $node instanceof Do_;

        return $isLoop || $node instanceof Closure || $node instanceof ArrowFunction;
    }

    /**
     * Whether the call parses code the test writes itself, given as a string, not read from a file.
     */
    private static function parsesWrittenCode(New_|StaticCall $use): bool
    {
        $arguments = $use->getArgs();
        $code = $arguments[1]->value ?? null;

        return $code instanceof String_ || $code instanceof InterpolatedString;
    }

    /**
     * A FileScan reads and parses only for ScanCache, on a file whose findings are not kept yet.
     */
    private static function isOutsideFileScan(Node $read): bool
    {
        if (! self::isFileParsing($read)) {
            return true;
        }

        $node = $read;

        while ($node instanceof Node && ! $node instanceof Class_) {
            $node = $node->getAttribute('parent');
        }

        if (! $node instanceof Class_) {
            return true;
        }

        $interfaces = array_map(self::nameText(...), $node->implements);

        return array_intersect($interfaces, self::SCAN_INTERFACES) === [];
    }

    /**
     * Whether the read parses or tokenizes one file, which a FileScan may do for ScanCache.
     */
    private static function isFileParsing(Node $read): bool
    {
        if ($read instanceof FuncCall) {
            return in_array(strtolower(self::functionName($read)), self::TOKENIZING_FUNCTIONS, true);
        }

        $isUse = $read instanceof New_ || $read instanceof StaticCall;

        return $isUse && in_array(self::className($read), self::FILE_PARSING_CLASSES, true);
    }

    private static function nameText(Name $name): string
    {
        return $name->toString();
    }

    private static function functionName(FuncCall $call): string
    {
        return $call->name instanceof Name ? $call->name->getLast() : '';
    }

    private static function className(New_|StaticCall $use): string
    {
        return $use->class instanceof Name ? $use->class->toString() : '';
    }

    /**
     * @return array{line: int, read: string}
     */
    private static function findingAt(Node $read): array
    {
        return ['line' => $read->getStartLine(), 'read' => self::nameOf($read)];
    }

    private static function nameOf(Node $read): string
    {
        if ($read instanceof FuncCall) {
            return self::functionName($read);
        }

        if ($read instanceof New_ || $read instanceof StaticCall) {
            $class = self::className($read);

            return substr($class, (int) strrpos('\\'.$class, '\\'));
        }

        if ($read instanceof Name) {
            return $read->getLast();
        }

        return self::PHP_TEMPLATE;
    }
}
