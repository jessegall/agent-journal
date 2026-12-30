<?php

declare(strict_types=1);

namespace Tests\Support\ExtensionGuide;

use App\Engine\Extensions\Reading\SyntaxFile;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Dto\PluginToolDescription;
use Domain\Plugins\Exceptions\PluginRefused;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Filesystem\Filesystem;
use ReflectionClass;
use Symfony\Component\Finder\Finder;
use Tools\Refactoring\PHP\Support\RefactorToolRegistry;

/**
 * Judges the guide for makers of extensions and plugins: what it names exists, and what it shows reads.
 */
final class GuideCheck
{
    /**
     * The files that hold the guide, from the root of the journal.
     */
    private const array PAGES = ['docs/extension-development/*.md', 'domain/Plugins/resources/help/*.md'];

    /**
     * The folders a path of the journal starts with.
     */
    private const string JOURNAL_PATH = '#^(app|config|docs|tools|\.ai|\.docker|tests/(Support|Fixtures|bin)|domain/[A-Z]\w+/)#';

    /**
     * The folders a path of a package starts with.
     */
    private const string PACKAGE_PATH = '#^(src|resources|lang|database|routes|replaces|tests|domain|bin)/#';

    /**
     * What Composer does without a script of that name.
     */
    private const array COMPOSER_COMMANDS = [
        'require',
        'install',
        'reinstall',
        'update',
        'remove',
        'config',
        'dump-autoload',
    ];

    /**
     * @var list<string>
     */
    private array $misses = [];

    /**
     * @var array<string, GuidePage> by their path
     */
    private array $pages = [];

    private readonly GuideNames $names;

    public function __construct(
        private readonly string $root,
        private readonly Filesystem $files,
        private readonly Kernel $console,
    ) {
        $this->names = new GuideNames($root, $files);

        foreach (self::PAGES as $pattern) {
            foreach ($files->glob("{$root}/{$pattern}") as $file) {
                $path = substr($file, strlen($root) + 1);

                $this->pages[$path] = GuidePage::of($path, $files->get($file));
            }
        }

        $this->names->learn(array_values($this->pages));
    }

    /**
     * Each name the guide gives that is not so, with its page and line.
     *
     * @return list<string>
     */
    public function misses(): array
    {
        foreach ($this->pages as $page) {
            foreach ($page->prose as [$line, $text]) {
                $this->judgeLinks($page, $line, $text);

                preg_match_all('/`([^`]+)`/', $text, $code);

                foreach ($code[1] as $words) {
                    $this->judgeWords($page, $line, $words);
                }
            }

            foreach ($page->blocks as $block) {
                $this->judgeBlock($page, $block);
            }
        }

        return $this->misses;
    }

    /**
     * Judges the fields and places the pages of plugins name in their tables.
     *
     * @return list<string>
     */
    public function pluginMisses(): array
    {
        $misses = [];
        $places = array_values(new ReflectionClass(PluginToolDescription::class)->getConstants());
        $sources = '';

        foreach (Finder::create()->files()->in("{$this->root}/domain/Plugins/src")->name('*.php') as $file) {
            $sources .= $this->files->get($file->getPathname());
        }

        foreach ($this->pages as $page) {
            if (! str_contains($page->path, 'plugin-')) {
                continue;
            }

            $given = array_filter($page->blocks, static fn (GuideBlock $block): bool => $block->language === 'json');
            $said = implode("\n", [...array_column($page->prose, 1), ...array_column($given, 'code')]);

            preg_match_all('/\{[A-Za-z]+\}/', $said, $named);

            foreach (array_unique($named[0]) as $place) {
                if (! in_array($place, $places, true)) {
                    $misses[] = "{$page->path}: no command takes {$place}";
                }
            }

            foreach ($page->prose as [$line, $text]) {
                if (preg_match('/^\| `(\w+)` \|/', $text, $field) === 1 && ! str_contains($sources, "'{$field[1]}'")
                    && ! str_contains($sources, "->{$field[1]}")) {
                    $misses[] = "{$page->path}:{$line}: the journal reads no field {$field[1]}";
                }
            }
        }

        return $misses;
    }

    /**
     * Notes one miss.
     */
    private function miss(GuidePage $page, int $line, string $what): void
    {
        $this->misses[] = "{$page->path}:{$line}: {$what}";
    }

    /**
     * Judges the links of a line: the file is there, and so is the heading it points at.
     */
    private function judgeLinks(GuidePage $page, int $line, string $text): void
    {
        preg_match_all('/\]\(([^)\s]+)\)/', $text, $links);

        foreach ($links[1] as $link) {
            if (str_starts_with($link, 'http')) {
                continue;
            }

            [$file, $anchor] = [...explode('#', $link, 2), ''];
            $folder = dirname($page->path);
            $target = $file === '' ? $page->path : $this->resolved("{$folder}/{$file}");

            if (! $this->files->exists("{$this->root}/{$target}")) {
                $this->miss($page, $line, "no file for the link {$link}");
            } elseif ($anchor !== '' && isset($this->pages[$target])
                && ! in_array($anchor, $this->pages[$target]->anchors(), true)) {
                $this->miss($page, $line, "no heading for the link {$link}");
            }
        }
    }

    /**
     * The path without its steps up.
     */
    private function resolved(string $path): string
    {
        $segments = [];

        foreach (explode('/', $path) as $segment) {
            if ($segment === '..') {
                array_pop($segments);
            } elseif ($segment !== '.' && $segment !== '') {
                $segments[] = $segment;
            }
        }

        return implode('/', $segments);
    }

    /**
     * Judges what stands between two backticks.
     */
    private function judgeWords(GuidePage $page, int $line, string $words): void
    {
        if (preg_match('/^(composer|php|sh|docker) /', $words) === 1) {
            $this->judgeCommand($page, $line, $words);
        } elseif (preg_match('/^#\[(\w+)/', $words, $attribute) === 1) {
            $this->judgeClass($page, $line, $attribute[1]);
        } elseif (preg_match('/^(?:new )?((?:[A-Z]\w*\\\\)+[A-Z]\w*)(?:::|\(|$)/', $words, $class) === 1) {
            $this->judgeClass($page, $line, $class[1]);
        } elseif (preg_match('/^([A-Z]\w+)::(\$?\w+)/', $words, $member) === 1) {
            $this->judgeClass($page, $line, $member[1]);
            $this->judgeMember($page, $line, $member[1], $member[2]);
        } elseif (preg_match('/^\$this->(\w+)\(/', $words, $call) === 1) {
            $isThere = $this->names->hasTestMethod($call[1]) || $this->names->hasMethodAnywhere($call[1]);

            if (! $isThere && ! $this->isShown($call[1])) {
                $this->miss($page, $line, "no test has the method {$call[1]}()");
            }
        } elseif (preg_match('/^(\w+)\(.*\)$/', $words, $call) === 1 && preg_match('/^[a-z]/', $call[1]) === 1) {
            if (! $this->names->hasMethodAnywhere($call[1]) && ! $this->isShown($call[1])
                && ! $this->names->isMadeUpAccess($call[1])) {
                $this->miss($page, $line, "no class has the method {$call[1]}()");
            }
        } elseif (preg_match('/^new ([A-Z]\w+)\(/', $words, $made) === 1
            || preg_match('/^([A-Z][a-z0-9]+(?:[A-Z][a-z0-9]*)+)$/', $words, $made) === 1) {
            $this->judgeClass($page, $line, $made[1]);
        } elseif (str_contains($words, '/') && preg_match('#^[\w.<>*/-]+$#', $words) === 1) {
            $this->judgePath($page, $line, $words);
        }
    }

    /**
     * Whether a block of the guide declares the method, which makes it the reader's own.
     */
    private function isShown(string $method): bool
    {
        return array_any(
            $this->pages,
            static fn (GuidePage $page): bool => str_contains($page->text, "function {$method}("),
        );
    }

    /**
     * Judges that the class is there.
     */
    private function judgeClass(GuidePage $page, int $line, string $name): void
    {
        if (! $this->names->knows($name)) {
            $this->miss($page, $line, "no class {$name}");
        }
    }

    /**
     * Judges that the class has the member.
     */
    private function judgeMember(GuidePage $page, int $line, string $class, string $member): void
    {
        if ($member !== 'class' && ! $this->names->hasMember($class, ltrim($member, '$'))) {
            $this->miss($page, $line, "{$class} has no {$member}");
        }
    }

    /**
     * Judges a path of the journal or of a package.
     */
    private function judgePath(GuidePage $page, int $line, string $path): void
    {
        $path = rtrim($path, '/');

        if (str_contains($path, '<') || str_contains($path, '*')) {
            return;
        }

        [$first, $second] = [...explode('/', $path), ''];
        $isOfDomain = $first !== 'domain' || $this->files->isDirectory("{$this->root}/domain/{$second}");
        $isOfJournal = preg_match(self::JOURNAL_PATH, $path) === 1 && $isOfDomain;

        if ($isOfJournal) {
            if (! $this->files->exists("{$this->root}/{$path}") && ! $this->isShownFile($path)) {
                $this->miss($page, $line, "no path {$path}");
            }

            return;
        }

        if (preg_match(self::PACKAGE_PATH, $path) === 1 && ! $this->isPackagePath($path)) {
            $this->miss($page, $line, "no package or block of the guide has {$path}");
        }
    }

    /**
     * Whether an example package has the path, or a block of the guide writes a file there.
     */
    private function isPackagePath(string $path): bool
    {
        $isInDomain = $this->files->glob("{$this->root}/domain/*/{$path}") !== [];

        if ($isInDomain || $this->files->exists("{$this->root}/{$path}")) {
            return true;
        }

        $folders = Finder::create()->directories()->in("{$this->root}/tests/Fixtures/Packages")->depth(0);

        foreach ($folders as $folder) {
            if ($this->files->exists("{$folder->getPathname()}/{$path}")
                || $this->files->glob("{$folder->getPathname()}/domain/*/{$path}") !== []) {
                return true;
            }
        }

        $reader = $this->files->get("{$this->root}/app/Engine/Extensions/Reading/ReadingPass.php");

        if (str_contains($reader, "'".basename($path)."'") || $this->isShownFile($path)) {
            return true;
        }

        return $this->names->isBuiltOnMadeUp(pathinfo($path, PATHINFO_FILENAME));
    }

    /**
     * Whether a block of the guide writes a file at the path.
     */
    private function isShownFile(string $path): bool
    {
        return array_any($this->pages, static fn (GuidePage $page): bool => str_contains($page->text, "**`{$path}"));
    }

    /**
     * Judges one command line.
     */
    private function judgeCommand(GuidePage $page, int $line, string $command): void
    {
        $command = preg_replace('/^docker compose exec app /', '', trim($command));
        $words = preg_split('/\s+/', (string) $command) ?: [];
        [$program, $first, $second] = [...$words, '', '', ''];

        if ($program === 'composer' && ! in_array($first, self::COMPOSER_COMMANDS, true)) {
            $scripts = json_decode($this->files->get("{$this->root}/composer.json"), true)['scripts'];

            if (! isset($scripts[$first])) {
                $this->miss($page, $line, "composer has no command {$first}");
            }
        } elseif ($program === 'php' && $first === 'artisan' && ! isset($this->console->all()[$second])) {
            $this->miss($page, $line, "artisan has no command {$second}");
        } elseif ($program === 'php' && $first === 'tools/refactor' && ! str_starts_with($second, '-')
            && ! isset(RefactorToolRegistry::ALL[$second]) && $second !== 'rename-extension') {
            $this->miss($page, $line, "tools/refactor has no tool {$second}");
        } elseif (in_array($program, ['php', 'sh'], true) && preg_match('#^(\.docker|tests|tools)/#', $first) === 1
            && ! $this->files->exists("{$this->root}/{$first}")) {
            $this->miss($page, $line, "no file {$first}");
        }
    }

    /**
     * Judges a code block by its language.
     */
    private function judgeBlock(GuidePage $page, GuideBlock $block): void
    {
        match ($block->language) {
            'php' => $this->judgePhp($page, $block),
            'json' => $this->judgeJson($page, $block),
            'sh' => $this->judgeShell($page, $block),
            default => null,
        };
    }

    /**
     * Judges that PHP parses, and that each class it takes or calls on is there.
     */
    private function judgePhp(GuidePage $page, GuideBlock $block): void
    {
        $code = $block->code;
        $isWhole = str_starts_with(ltrim($code), '<?php');
        $plain = str_replace('…', '', $code);
        $parts = preg_split('/\n\s*\n/', $plain) ?: [$plain];

        if (! self::parses($plain) && ($isWhole || ! array_all($parts, self::parses(...)))) {
            $this->miss($page, $block->line, 'the PHP does not parse');
        }

        foreach (explode("\n", $code) as $number => $text) {
            $line = $block->line + 1 + $number;

            if (preg_match('/^use ([\w\\\\]+)(?: as \w+)?;/', $text, $use) === 1) {
                $this->judgeClass($page, $line, $use[1]);
            }

            preg_match_all('/(?<![\w\\\\$>])([A-Z]\w+)::(\w+)/', $text, $calls, PREG_SET_ORDER);

            foreach ($calls as [, $class, $member]) {
                $this->judgeClass($page, $line, $class);
                $this->judgeMember($page, $line, $class, $member);
            }
        }
    }

    /**
     * Whether the code parses, as a file, or as what stands in a class, a method or a list.
     */
    private static function parses(string $code): bool
    {
        if (str_starts_with(ltrim($code), '<?php')) {
            return SyntaxFile::parse($code)->isDefined();
        }

        preg_match_all('/^use [^\n]+;$/m', $code, $uses);

        $imports = implode("\n", $uses[0]);
        $rest = (string) preg_replace('/^use [^\n]+;$/m', '', $code);

        return array_any([
            "<?php\n{$code}",
            "<?php\n{$imports}\n{$rest}\nclass Guide {}",
            "<?php\n{$imports}\n{$rest}\n{}",
            "<?php\n{$imports}\nclass Guide\n{\n{$rest}\n}\n}",
            "<?php\n{$imports}\nclass Guide\n{\n{$rest}\n}",
            "<?php\n{$imports}\nfunction guide()\n{\n{$rest}\n;}",
            "<?php\n{$imports}\n\$guide = [\n{$rest}\n];",
        ], static fn (string $wrap): bool => SyntaxFile::parse($wrap)->isDefined());
    }

    /**
     * Judges that JSON reads, and that a manifest of a plugin is one the journal takes.
     */
    private function judgeJson(GuidePage $page, GuideBlock $block): void
    {
        $value = json_decode($block->code, true);
        $isPart = ! str_starts_with(ltrim($block->code), '{') && json_decode("{{$block->code}}", true) !== null;

        if ($value === null && ! $isPart) {
            $this->miss($page, $block->line, 'the JSON does not read');
        } elseif (isset($value['manifestVersion'])) {
            try {
                PluginManifest::fromJson($block->code);
            } catch (PluginRefused $refusal) {
                $this->miss($page, $block->line, "the manifest is refused: {$refusal->getMessage()}");
            }
        }
    }

    /**
     * Judges each command of a shell block.
     */
    private function judgeShell(GuidePage $page, GuideBlock $block): void
    {
        foreach (explode("\n", $block->code) as $number => $text) {
            $this->judgeCommand($page, $block->line + 1 + $number, $text);
        }
    }
}
