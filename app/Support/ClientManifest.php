<?php

declare(strict_types=1);

namespace App\Support;

use App\Support\Exceptions\ClientManifestInvalid;
use App\Support\Files\Contracts\Files;
use App\Support\Files\Dtos\FilePath;
use App\Support\Types\LoaderTypes;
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
        private LoaderTypes $loaderTypes,
        private Files $files,
    ) {}

    /**
     * Writes every artifact under the project root and answers with their shared hash.
     */
    public function write(string $projectRoot): string
    {
        $base = $this->files->filePathOf($projectRoot);
        $root = $this->files->realPath($base);
        $folders = $this->domainFolders($root);
        $digest = substr(sha1((string) json_encode($folders)), 0, 12);

        $artifacts = [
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
                'sources' => array_map(fn (string $path) => '../../../'.$path, array_values($folders)),
            ]),
            'resources/js/generated/loaders.ts' => $this->render('loaders.ts', [
                'hash' => $digest,
                'imports' => $this->loaderTypes->imports(),
                'loaders' => $this->loaderTypes->descriptors(),
            ]),
            'resources/js/generated/domain-roots.json' => json_encode(
                ['hash' => $digest, 'owners' => $folders],
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
            )."\n",
        ];

        foreach ($artifacts as $path => $content) {
            if (trim($content) === '' || ! str_contains($content, $digest)) {
                throw ClientManifestInvalid::emptyOrUnmarked($path);
            }
        }

        $this->replaceTogether($base, $artifacts, $digest);

        return $digest;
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
            '@components' => 'resources/js/components',
            '@layouts' => 'resources/js/layouts',
            '@shared' => 'resources/js/shared',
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
            '@components/*' => ['./resources/js/components/*'],
            '@layouts/*' => ['./resources/js/layouts/*'],
            '@shared/*' => ['./resources/js/shared/*'],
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
                $file = $base->child("{$path}.{$digest}.tmp");
                $this->files->write($file, $content);
            }

            $replaced = [];

            try {
                foreach (array_keys($artifacts) as $path) {
                    $this->keepPrevious($base, $path, $digest);
                    $replaced[] = $path;
                    $child = $base->child("{$path}.{$digest}.tmp");
                    $this->files->move($child, $base->child($path));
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
            $child = $base->child($path);
            $to = $base->child("{$path}.{$digest}.previous");
            $this->files->move($child, $to);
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
            $child = $base->child("{$path}.{$digest}.previous");

            if ($this->files->exists($child)) {
                $this->files->move($child, $base->child($path));
            }
        }

        foreach ($paths as $path) {
            $file = $base->child("{$path}.{$digest}.tmp");

            if ($this->files->exists($file)) {
                $this->files->delete($file);
            }
        }
    }

    private function forgetPrevious(FilePath $base, string $path, string $digest): void
    {
        $file = $base->child("{$path}.{$digest}.previous");

        if ($this->files->exists($file)) {
            $this->files->delete($file);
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
