<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Vue;

use App\Engine\Options\Option;
use Tests\Architecture\Support\FrontendLayout;
use Tests\Architecture\Support\VueElement;
use Tests\Architecture\Support\VueTemplateReader;

/**
 * A Vue file as the extraction of a component reads it: its template, its imports and the folder of its owner.
 */
final class VueFile
{
    /**
     * Each import alias with the folder it stands for, the longest first.
     */
    private const array ALIASES = [
        '@components/' => 'resources/js/components/',
        '@layouts/' => 'resources/js/layouts/',
        '@shared/' => 'resources/js/shared/',
        '@generated/types/' => 'resources/js/generated/types/',
        '@generated/routes/' => 'resources/js/routes/',
        '@/' => 'resources/js/',
    ];

    /**
     * The location.
     */
    private const string LOCATION = '~^(.*?/)((?:domain/(?:Core/)?[^/]+/)?resources/js/.+)$~';

    /**
     * The import.
     */
    private const string IMPORT = '~^import\s+(type\s+)?([^;]*?)\s+from\s+["\']([^"\']+)["\'];?[ \t]*\n~m';

    /**
     * @var list<VueImport>|null
     */
    private array|null $imports = null;

    /**
     * @param  string  $path  the file, from its project's folder
     * @param  string  $code
     */
    public function __construct(
        public readonly string $path,
        public readonly string $code,
    ) {}

    /**
     * The project's folder and the path from it of a frontend file; empty for a file outside every frontend folder.
     *
     * @param  string  $absolute
     * @return array{string, string}|array{}
     */
    public static function located(string $absolute): array
    {
        if (preg_match(self::LOCATION, $absolute, $match) === 1) {
            return [
                $match[1],
                $match[2],
            ];
        }

        return [];
    }

    /**
     * @return string
     */
    public function name(): string
    {
        return basename($this->path, '.vue');
    }

    /**
     * The script folder of the domain or of core that the file belongs to.
     */
    public function owner(): string
    {
        return substr($this->path, 0, (int) strpos($this->path, 'resources/js/')).'resources/js';
    }

    /**
     * The folder of the page the file belongs to; none for a file outside every page.
     */
    public function pageFolder(): string|null
    {
        $isInPage = preg_match('~^.*?resources/js/pages/[^/]+~', $this->path, $match) === 1;

        if ($isInPage) {
            return $match[0];
        }

        return null;
    }

    /**
     * @return VueElement|null
     */
    public function template(): VueElement|null
    {
        return VueTemplateReader::templateOf($this->code);
    }

    /**
     * The element that starts at the place in the code.
     */
    public function elementAt(int $start): VueElement|null
    {
        $elements = $this->template()?->withDescendants() ?? [];

        return array_find($elements, static fn (VueElement $element): bool => $element->start === $start);
    }

    /**
     * Whether the file draws nothing but this one element.
     */
    public function isDrawnBy(VueElement $element): bool
    {
        $content = $this->template()?->content() ?? [];

        return count($content) === 1 && $content[0] instanceof VueElement && $content[0]->start === $element->start;
    }

    /**
     * Whether the file's own style block names one of the classes.
     *
     * @param  list<string>  $classes
     * @return bool
     */
    public function styles(array $classes): bool
    {
        preg_match_all('~<style\b[^>]*>(.*?)</style>~s', $this->code, $blocks);

        $style = implode("\n", $blocks[1]);

        return array_any($classes, static fn (string $class): bool => str_contains($style, ".{$class}"));
    }

    /**
     * @return list<VueImport>
     */
    public function imports(): array
    {
        if ($this->imports !== null) {
            return $this->imports;
        }

        preg_match_all(self::IMPORT, $this->code, $statements, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        $imports = [];

        foreach ($statements as $statement) {
            $names = $statement[2][0];
            $hasDefault = preg_match('/^(\w+)/', $names, $default) === 1;
            $hasNamed = preg_match('/\{(.*)\}/s', $names, $named) === 1;

            $imports[] = new VueImport(
                $hasDefault ? $default[1] : null,
                $hasNamed ? (preg_split('/\s*,\s*/', trim($named[1]), -1, PREG_SPLIT_NO_EMPTY) ?: []) : [],
                $statement[3][0],
                Option::fromValue($statement[1][0])->isDefined() && $statement[1][1] !== -1,
                $statement[0][1],
                $statement[0][1] + strlen($statement[0][0]),
            );
        }

        return $this->imports = $imports;
    }

    /**
     * The import that gives the component of this name.
     */
    public function importOf(string $name): VueImport|null
    {
        return array_find($this->imports(), static fn (VueImport $import): bool => ! $import->isType && $import->gives($name));
    }

    /**
     * The path from the project's folder that an import names; none for a package.
     */
    public function targetOf(string $specifier): string|null
    {
        if (str_starts_with($specifier, '.')) {
            return FrontendLayout::joined(dirname($this->path), $specifier);
        }

        foreach (self::ALIASES as $alias => $folder) {
            if (str_starts_with($specifier, $alias)) {
                return $folder.substr($specifier, strlen($alias));
            }
        }

        return null;
    }

    /**
     * How a file imports another: by a relative path within one domain or from a page to its partials, else by the alias of the
     * folder.
     */
    public static function specifierOf(string $target, string $from): string
    {
        $page = dirname($from).'/';

        if (str_starts_with($target, $page.'partials/')) {
            return './'.substr($target, strlen($page));
        }

        foreach (self::ALIASES as $alias => $folder) {
            if (str_starts_with($target, $folder)) {
                return $alias.substr($target, strlen($folder));
            }
        }

        $targetFolders = explode('/', $target);
        $fromFolders = explode('/', dirname($from));

        while ($fromFolders !== [] && $fromFolders[0] === $targetFolders[0]) {
            array_shift($fromFolders);
            array_shift($targetFolders);
        }

        $up = $fromFolders === [] ? './' : str_repeat('../', count($fromFolders));

        return $up.implode('/', $targetFolders);
    }
}
