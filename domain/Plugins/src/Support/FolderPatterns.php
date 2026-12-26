<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

/**
 * Patterns that name folders and files of a project, such as app, domain and any folder called tests.
 */
final readonly class FolderPatterns
{
    /**
     * The pattern that names the project itself, for one whose code stands beside its other files.
     */
    public const string WHOLE_PROJECT = '.';

    /**
     * The most patterns one list of folders holds.
     */
    public const int LIMIT = 200;

    /**
     * @param  list<string>  $patterns  relative to the project; two stars stand for any depth
     */
    public function __construct(private array $patterns) {}

    /**
     * Whether every pattern stays inside the project, and there are not too many of them. A hidden folder may be named.
     */
    public function areInProject(): bool
    {
        return count($this->patterns) <= self::LIMIT && array_all($this->patterns, self::isInProject(...));
    }

    /**
     * Those of the paths that one of the patterns names, or that lie in a folder it names.
     *
     * @param  list<string>  $paths
     * @return list<string>
     */
    public function pathsIn(array $paths): array
    {
        if ($this->patterns === []) {
            return [];
        }

        return array_values((array) preg_grep($this->expression(), $paths));
    }

    /**
     * Those of the paths that no pattern names.
     *
     * @param  list<string>  $paths
     * @return list<string>
     */
    public function pathsOutside(array $paths): array
    {
        if ($this->patterns === []) {
            return $paths;
        }

        return array_values((array) preg_grep($this->expression(), $paths, PREG_GREP_INVERT));
    }

    /**
     * Whether one of the patterns names the path or a folder it lies in.
     */
    public function hold(string $path): bool
    {
        return $this->pathsIn([$path]) !== [];
    }

    /**
     * Whether the pattern is relative and takes no step up.
     */
    private static function isInProject(string $pattern): bool
    {
        $names = explode('/', rtrim($pattern, '/'));

        return ! str_contains($pattern, '\\') && array_all($names, self::isFolderName(...));
    }

    /**
     * Whether the text names something in the folder it stands in, not that folder itself or the one above it.
     */
    private static function isFolderName(string $name): bool
    {
        return strlen($name) > 0 && $name !== '..';
    }

    /**
     * The one regular expression of all patterns.
     */
    private function expression(): string
    {
        $shapes = array_map(self::shapeOf(...), $this->patterns);
        $any = implode('|', $shapes);

        return "#^(?:{$any})(?:/.*)?$#D";
    }

    /**
     * The shape of the pattern, without the strokes at its ends.
     */
    private static function shapeOf(string $pattern): string
    {
        if ($pattern === self::WHOLE_PROJECT) {
            return '.*';
        }

        return PathPattern::shapeOf(trim($pattern, '/'));
    }
}
