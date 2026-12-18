<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use PhpParser\Node\Stmt\ClassMethod;

/**
 * Reads the classes a method gives back: those its return type names and those its doc comment's @return line names.
 */
final readonly class ReturnNameReader
{
    /**
     * The classes and types the method's return type and its @return line name.
     *
     * @param  ClassMethod  $method
     * @param  list<NameUse>  $documentNames  the names of the method's file, as ParsedFile::docblockNames() gives them
     * @return list<string>
     */
    public static function namesOf(ClassMethod $method, array $documentNames): array
    {
        $native = $method->returnType === null ? [] : DeclaredTypeReader::namesIn($method->returnType);

        return [
            ...$native,
            ...self::documentedNamesOf($method, $documentNames),
        ];
    }

    /**
     * Whether the name is a class rather than one of PHP's own types, which the reader gives in lower case.
     */
    public static function isClassName(string $name): bool
    {
        return strtolower($name) !== $name || str_contains($name, '\\');
    }

    /**
     * The classes the @return line of the method's doc comment names.
     *
     * @param  ClassMethod  $method
     * @param  list<NameUse>  $documentNames
     * @return list<string>
     */
    private static function documentedNamesOf(ClassMethod $method, array $documentNames): array
    {
        $document = $method->getDocComment();

        if ($document === null) {
            return [];
        }

        $returnLines = [];

        foreach (explode("\n", $document->getText()) as $offset => $text) {
            if (str_starts_with(ltrim($text, " *\t"), '@return')) {
                $returnLines[] = $document->getStartLine() + $offset;
            }
        }

        $names = [];

        foreach ($documentNames as $use) {
            if (in_array($use->line, $returnLines, true)) {
                $names[] = $use->name;
            }
        }

        return $names;
    }
}
