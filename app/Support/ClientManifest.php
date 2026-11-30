<?php

declare(strict_types=1);

namespace App\Support;

use App\CorePages;
use App\Exceptions\ClientManifestInvalid;
use App\Files\Contracts\Files;
use App\Support\Types\LoaderTypes;
use App\Support\Types\PagePropTypes;
use App\Support\Types\TypeOwners;
use App\Values\FilePath;
use App\Web\Declarations\RegisteredPage;
use Illuminate\Contracts\View\Factory;
use Throwable;

/**
 * Writes the browser build's view of the installed domains: the component map, the TypeScript paths, the Vite aliases,
 * the Tailwind sources and the loader descriptors. All are rendered and checked first, then replaced together under one
 * content hash, so a failure leaves the previous build whole.
 */
final readonly class ClientManifest
{
    /**
     * The TypeScript files outside the domains, kept in the generated include list.
     */
    private const array SHARED_INCLUDES = [
        'resources/js/**/*.ts',
        'resources/js/**/*.d.ts',
        'resources/js/**/*.tsx',
        'resources/js/**/*.vue',
    ];

    public function __construct(
        private ClientDeclarations $declarations,
        private Factory $views,
        private PagePropTypes $propTypes,
        private LoaderTypes $loaderTypes,
        private Files $files,
        private TypeOwners $typeOwners,
    ) {}

    /**
     * Writes every artifact under the project root and answers with their shared hash.
     */
    public function write(string $projectRoot): string
    {
        $base = $this->files->filePathOf($projectRoot);
        $root = $this->files->realPath($base);
        $components = $this->components($root);
        $folders = $this->domainFolders($root);
        $renderers = $this->renderers($root);

        $digest = substr(sha1((string) json_encode([$components, $folders, $renderers])), 0, 12);

        $checks = $this->propChecks($root);

        $artifacts = [
            'resources/js/generated/ui-manifest.ts' => $this->render('ui-manifest.ts', [
                'hash' => $digest,
                'components' => array_map(fn (string $path) => '../../../'.$path, $components),
                'declaredPages' => array_values(array_unique(array_map(
                    fn (RegisteredPage $page) => $page->componentName(),
                    $this->declarations->pages(),
                ))),
            ]),
            'tsconfig.domains.json' => $this->typeScriptConfig($digest, $folders),
            'vite.domains.ts' => $this->render('vite.domains.ts', [
                'hash' => $digest,
                'aliases' => $this->aliases($folders),
                'vendorRoots' => array_values(
                    array_filter($folders, fn (string $path) => str_starts_with($path, 'vendor/')),
                ),
            ]),
            'resources/css/generated/domain-sources.css' => $this->render('domain-sources.css', [
                'hash' => $digest,
                'sources' => array_map(
                    fn (string $path) => '../../../'.$path,
                    array_values($folders),
                ),
            ]),
            'resources/js/generated/types/page-props.ts' => $this->render('page-props.ts', [
                'hash' => $digest,
                'imports' => $this->propTypes->imports(),
                'pages' => $this->propTypes->pageProps(),
                'windows' => $this->propTypes->windowProps(),
            ]),
            'resources/js/generated/types/component-nodes.ts' => $this->render('component-nodes.ts', [
                'hash' => $digest,
                'renderers' => $renderers,
            ]),
            'resources/js/generated/loaders.ts' => $this->render('loaders.ts', [
                'hash' => $digest,
                'imports' => $this->loaderTypes->imports(),
                'loaders' => $this->loaderTypes->descriptors(),
            ]),
            'resources/js/generated/ui-prop-checks.ts' => $this->render(
                'ui-prop-checks.ts',
                [
                    'hash' => $digest,
                    'checks' => $checks,
                    'dataTypes' => array_values(array_unique(array_column($checks, 'dataType'))),
                ],
            ),
            'resources/js/generated/domain-roots.json' => json_encode(
                ['hash' => $digest, 'owners' => $folders],
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
            )."\n",
            'bootstrap/cache/ui-components.php' => <<<'TEXT'
            <?php

            return 
            TEXT.var_export($components, true).";\n",
        ];

        foreach ($artifacts as $path => $content) {
            if (trim($content) === ''
                || ! str_contains($content, $digest)
                && $path !== 'bootstrap/cache/ui-components.php') {
                throw ClientManifestInvalid::emptyOrUnmarked($path);
            }
        }

        $this->replaceTogether($base, $artifacts, $digest);

        return $digest;
    }

    /** @return array<string, array{path: string, types: list<string>, native: bool, layoutPart: bool}> */
    private function renderers(string $root): array
    {
        $renderers = [];

        foreach ($this->declarations->renderers()->bindings as $class => $binding) {
            $key = $binding->wireKey();
            $owner = $this->typeOwners->ownerOf($class);
            $symbol = TypeOwners::symbolOf($class);

            $renderers[$key]['path'] = '../../../../'.$this->fromRoot($root, $binding->file);
            $renderers[$key]['types'][] = "import('./{$owner}').{$symbol}";
            $renderers[$key]['native'] = $binding->isNative;
            $renderers[$key]['layoutPart'] = $binding->isLayoutPart;
        }

        ksort($renderers);

        return $renderers;
    }

    /**
     * Every component by its unique name, as a path from the project root: the guest layout the sign-in page is drawn
     * by, and each declared page and section by its domain and path.
     *
     * @return array<string, string>
     */
    private function components(string $root): array
    {
        $login = CorePages::login();
        $guest = CorePages::loginOwner();

        $components = [
            $guest->presentationName($login->component, true) => $this->fromRoot(
                $root,
                $guest->presentationFile('login', $login->component, true),
            ),
        ];

        foreach ($this->declarations->pages() as $page) {
            $components[$page->componentName()] = $this->fromRoot($root, $page->componentFile);
            $window = $page->windowComponentName();

            if ($window !== null && $page->windowFile !== null) {
                $components[$window] = $this->fromRoot($root, $page->windowFile);
            }
        }

        foreach ($this->declarations->sections() as $section) {
            $components[$section->componentName()] = $this->fromRoot($root, $section->componentFile);
        }

        foreach ($this->declarations->nativeParts() as $name => $file) {
            $components[$name] = $this->fromRoot($root, $file);
        }

        ksort($components);

        return $components;
    }

    /**
     * One check per page component: the props its page gives it, and the component file.
     *
     * @return array<string, array{type: string, path: string, dataType: string}>
     */
    private function propChecks(string $root): array
    {
        $checks = [];

        foreach ($this->declarations->pages() as $page) {
            $name = str_replace(['.', '-'], '_', $page->key);
            $dataType = $this->propTypes->dataTypeOf($page);

            $checks["accepts_{$name}"] = [
                'type' => "{ data: {$dataType} }",
                'path' => '../../../'.$this->fromRoot($root, $page->componentFile),
                'dataType' => $dataType,
            ];

            if ($page->window !== null && $page->windowFile !== null) {
                $pane = class_basename($page->window->type);

                $checks["accepts_window_{$name}"] = [
                    'type' => $pane,
                    'path' => '../../../'.$this->fromRoot($root, $page->windowFile),
                    'dataType' => $pane,
                ];
            }
        }

        ksort($checks);

        return $checks;
    }

    /**
     * Each domain's component folder that exists, by domain key, as a path from the project root.
     *
     * @return array<string, string>
     */
    private function domainFolders(string $root): array
    {
        $folders = [];

        foreach ($this->declarations->owners() as $owner) {
            $scripts = $this->files->filePathOf($owner->scriptFolder);

            if ($this->files->isFolder($scripts)) {
                $folders[$owner->key] = $this->fromRoot($root, $this->files->realPath($scripts));
            }
        }

        ksort($folders);

        return $folders;
    }

    /**
     * @param  array<string, string>  $folders
     * @return array<string, string>
     */
    private function aliases(array $folders): array
    {
        $aliases = [
            '@library' => 'resources/js/library',
            '@generated/types' => 'resources/js/generated/types',
            '@generated/routes' => 'resources/js/routes',
        ];

        foreach ($folders as $key => $path) {
            $aliases["@domain/{$key}"] = $path;
        }

        return $aliases;
    }

    /**
     * @param  array<string, string>  $folders
     */
    private function typeScriptConfig(string $digest, array $folders): string
    {
        $paths = [
            '@/*' => ['./resources/js/*'],
            '@library/*' => ['./resources/js/library/*'],
            '@generated/types/*' => ['./resources/js/generated/types/*'],
            '@generated/routes/*' => ['./resources/js/routes/*'],
        ];

        $include = self::SHARED_INCLUDES;

        foreach ($folders as $key => $path) {
            $paths["@domain/{$key}/*"] = ["./{$path}/*"];
            array_push($include, "{$path}/**/*.ts", "{$path}/**/*.vue");
        }

        $config = [
            '//' => "Generated by php artisan journal:client-manifest from the installed domains ({$digest}); do not edit.",
            'compilerOptions' => ['paths' => $paths],
            'include' => $include,
        ];

        return json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
    }

    /**
     * @param  array<string, mixed>  $templateFields
     */
    private function render(string $template, array $templateFields): string
    {
        return $this->views->file(
            dirname(__DIR__, 2)."/resources/views/generators/{$template}.blade.php",
            $templateFields,
        )->render();
    }

    /**
     * Writes each artifact beside its target first, then, one generation at a time under the manifest's lock, moves
     * them all into place; a move that fails puts every file it replaced back, so the build reads one whole generation.
     *
     * @param  array<string, string>  $artifacts
     */
    private function replaceTogether(FilePath $base, array $artifacts, string $digest): void
    {
        $lock = $base->child('bootstrap/cache/client-manifest.lock');

        $this->files->locked($lock, function () use ($base, $artifacts, $digest): void {
            foreach ($artifacts as $path => $content) {
                $this->files->write($base->child("{$path}.{$digest}.tmp"), $content);
            }

            $replaced = [];

            try {
                foreach (array_keys($artifacts) as $path) {
                    $this->keepPrevious($base, $path, $digest);
                    $replaced[] = $path;
                    $this->files->move($base->child("{$path}.{$digest}.tmp"), $base->child($path));
                }
            } catch (Throwable $failure) {
                $this->restorePrevious($base, $replaced, array_keys($artifacts), $digest);

                throw $failure;
            }

            foreach ($replaced as $path) {
                $this->forgetPrevious($base, $path, $digest);
            }
        });
    }

    private function keepPrevious(FilePath $base, string $path, string $digest): void
    {
        if ($this->files->exists($base->child($path))) {
            $this->files->move($base->child($path), $base->child("{$path}.{$digest}.previous"));
        }
    }

    /**
     * Puts back each file a failed generation had already moved aside, and leaves none of its staged files behind.
     *
     * @param  list<string>  $replaced
     * @param  list<string>  $paths
     */
    private function restorePrevious(FilePath $base, array $replaced, array $paths, string $digest): void
    {
        foreach ($replaced as $path) {
            if ($this->files->exists($base->child("{$path}.{$digest}.previous"))) {
                $this->files->move($base->child("{$path}.{$digest}.previous"), $base->child($path));
            }
        }

        foreach ($paths as $path) {
            if ($this->files->exists($base->child("{$path}.{$digest}.tmp"))) {
                $this->files->delete($base->child("{$path}.{$digest}.tmp"));
            }
        }
    }

    private function forgetPrevious(FilePath $base, string $path, string $digest): void
    {
        if ($this->files->exists($base->child("{$path}.{$digest}.previous"))) {
            $this->files->delete($base->child("{$path}.{$digest}.previous"));
        }
    }

    /**
     * A file's path from the project root, both real paths, climbing out of the root with .. when the file lies
     * outside it.
     */
    private function fromRoot(string $root, string $file): string
    {
        $from = explode('/', trim($root, '/'));
        $to = explode('/', trim($file, '/'));
        $shared = 0;

        while ($shared < count($from) && $shared < count($to) && $from[$shared] === $to[$shared]) {
            $shared++;
        }

        return implode('/', [...array_fill(0, count($from) - $shared, '..'), ...array_slice($to, $shared)]);
    }
}
