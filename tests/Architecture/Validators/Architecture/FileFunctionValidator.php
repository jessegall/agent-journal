<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Override;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The journal's code reaches files only through an injected filesystem. The fault is a PHP function that opens, reads,
 * writes, lists or inspects a file by its path, or a new SplFileObject, outside the engine's JournalFilesystem.
 * Each finding is "line<TAB>function".
 *
 * @extends CodeValidator<string>
 */
final readonly class FileFunctionValidator extends CodeValidator
{
    /**
     * The file functions.
     */
    private const array FILE_FUNCTIONS = [
        'fopen',
        'file_get_contents',
        'file_put_contents',
        'file',
        'readfile',
        'gzopen',
        'gzfile',
        'scandir',
        'opendir',
        'glob',
        'unlink',
        'rmdir',
        'mkdir',
        'rename',
        'copy',
        'touch',
        'tempnam',
        'tmpfile',
        'is_file',
        'is_dir',
        'file_exists',
        'filesize',
        'filemtime',
        'chmod',
        'chown',
        'readlink',
        'symlink',
        'realpath',
    ];

    /**
     * The file object.
     */
    private const string FILE_OBJECT = 'SplFileObject';

    /**
     * The journal filesystem.
     */
    private const string JOURNAL_FILESYSTEM = 'app/Engine/Files/JournalFilesystem.php';

    /**
     * The test support.
     */
    private const string TEST_SUPPORT = 'app/Engine/Testing/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'file-functions:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $isAllowed = str_ends_with($file->path, self::JOURNAL_FILESYSTEM) || str_contains($file->path, self::TEST_SUPPORT);

        if ($isAllowed) {
            return [];
        }

        $calls = array_filter(NodeIndex::findInstanceOf($file->statements, FuncCall::class), self::isFileFunction(...));
        $objects = array_filter(NodeIndex::findInstanceOf($file->statements, New_::class), self::isFileObject(...));

        return [
            ...array_map(self::callFindingOf(...), $calls),
            ...array_map(self::objectFindingOf(...), $objects),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Reach files through the injected JournalFilesystem (or Laravel\'s Filesystem), never a PHP file function.';
    }

    /**
     * Whether the call is a PHP function that works on a file by its path.
     */
    private static function isFileFunction(FuncCall $call): bool
    {
        return $call->name instanceof Name && in_array($call->name->toLowerString(), self::FILE_FUNCTIONS, true);
    }

    /**
     * Whether the object made is a file opened by its path.
     */
    private static function isFileObject(New_ $object): bool
    {
        return $object->class instanceof Name && $object->class->getLast() === self::FILE_OBJECT;
    }

    /**
     * The finding of a file function: its line and its name.
     */
    private static function callFindingOf(FuncCall $call): string
    {
        $name = $call->name instanceof Name ? $call->name->toString() : '';

        return "{$call->getStartLine()}\t{$name}";
    }

    /**
     * The finding of a file object: its line and its class.
     */
    private static function objectFindingOf(New_ $object): string
    {
        return "{$object->getStartLine()}\t".self::FILE_OBJECT;
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('a file read by its path is found, a stream already open is not', ['tests/Fixtures/FileFunctions'], [
                        "13\tfile_get_contents",
                        "18\tSplFileObject",
                    ]),
                ];
            }
        };
    }
}
