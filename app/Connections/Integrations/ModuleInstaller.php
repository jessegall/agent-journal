<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\ModuleInstallRefused;
use App\Connections\Integrations\Values\ModuleDigests;
use App\Connections\Integrations\Declarations\GithubSource;
use App\Connections\Integrations\Values\ModuleOrigin;
use Closure;
use App\Files\Contracts\Files;
use App\Files\Enums\Permissions;
use App\Files\Enums\Place;
use App\Values\FilePath;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Installs, updates and removes integration modules as immutable snapshots in the integrations place: each release is
 * published whole under .installed/<key>/<revision> and then made active by replacing the active index in one step,
 * under one lock. A module that runs code of its own is installed only with both of its digests approved, and a
 * refused or failed install leaves the active modules as they were.
 */
final readonly class ModuleInstaller
{
    public const string INSTALLED = '.installed';

    private const string INDEX = '.installed/index.json';

    private const string STAGING = '.staging';

    private const string LOCK = '.installed/install.lock';

    public function __construct(private Files $files, private ModuleLoader $loader, private GithubModules $github) {}

    /**
     * Reads the module in the folder and, for a definition whose code is hosted apart, fetches that wrapper once at
     * its ref, and hands both to the work with where the code came from, before any code is approved or loaded.
     *
     * @template T
     *
     * @param  Closure(ModuleSnapshot, ModuleOrigin|null): T  $work  receives the code's origin when it is hosted apart
     * @return T
     */
    public function resolved(FilePath $folder, Closure $work): mixed
    {
        $snapshot = ModuleSnapshot::of($this->files, $folder);
        $source = $snapshot->definition->source;

        if (! $source instanceof GithubSource) {
            return $work($snapshot, null);
        }

        return $this->github->fetched(
            $source->repository,
            $source->ref,
            fn (FilePath $checkout, ModuleOrigin $code) => $work(
                $snapshot->withWrapper($this->files, $checkout->child($source->folder())),
                $code,
            ),
        );
    }

    /**
     * Installs the module in the folder; installing the same contents from the same place again answers the receipt
     * it already has.
     */
    public function install(
        FilePath $folder,
        ModuleOrigin|null $origin = null,
        ModuleDigests|null $approved = null,
    ): ModuleInstallReceipt {
        return $this->resolved($folder, fn (ModuleSnapshot $snapshot, ModuleOrigin|null $code) => $this->publish(
            $snapshot,
            $folder,
            $origin,
            $code,
            $approved,
            isUpdate: false,
        ));
    }

    public function update(
        FilePath $folder,
        ModuleOrigin|null $origin = null,
        ModuleDigests|null $approved = null,
    ): ModuleInstallReceipt {
        return $this->resolved($folder, fn (ModuleSnapshot $snapshot, ModuleOrigin|null $code) => $this->publish(
            $snapshot,
            $folder,
            $origin,
            $code,
            $approved,
            isUpdate: true,
        ));
    }

    /**
     * Stops every new use of the module at once; its release stays in place until its cleanup no longer needs its code.
     */
    public function remove(string $key): ModuleInstallReceipt
    {
        return $this->files->locked($this->path(self::LOCK), function () use ($key) {
            $index = $this->index();
            $receipt = $index[$key] ?? throw ModuleInstallRefused::notInstalled($key);
            unset($index[$key]);
            $this->writeIndex($index);

            return $receipt;
        });
    }

    /**
     * The receipts of the active installed modules, by key.
     *
     * @return array<string, ModuleInstallReceipt>
     */
    public function index(): array
    {
        $index = $this->path(self::INDEX);

        if (! $this->files->exists($index)) {
            return [];
        }

        return array_map(ModuleInstallReceipt::fromSnapshot(...), $this->files->readJson($index));
    }

    /**
     * The definitions of the active installed modules, read from their releases.
     *
     * @return list<IntegrationDefinition>
     */
    public function definitions(): array
    {
        return array_values(array_map(
            fn (ModuleInstallReceipt $receipt) => $this->loader->definitionAt(
                $this->path($receipt->release),
                $receipt->key,
            ),
            $this->index(),
        ));
    }

    private function publish(
        ModuleSnapshot $snapshot,
        FilePath $folder,
        ModuleOrigin|null $origin,
        ModuleOrigin|null $codeOrigin,
        ModuleDigests|null $approved,
        bool $isUpdate,
    ): ModuleInstallReceipt {
        $this->files->makeFolder($this->path(self::INSTALLED), Permissions::Shared);

        $publishing = function () use ($snapshot, $folder, $origin, $codeOrigin, $approved, $isUpdate) {
            $key = $snapshot->definition->key;
            $origin ??= ModuleOrigin::localFolder($this->files->realPath($folder), $snapshot->digests);
            $codeOrigin ??= $origin;
            $index = $this->index();
            $current = $index[$key] ?? null;

            $shipped = $this->loader->shipped();

            if (in_array($key, array_map(fn (IntegrationDefinition $definition) => $definition->key, $shipped), true)) {
                throw ModuleInstallRefused::shipped($key);
            }

            if (! $snapshot->definition->isDataOnly() && $approved != $snapshot->digests) {
                throw ModuleInstallRefused::needsApproval($key);
            }

            // A new wrapper commit is a new release, so it never runs under the release its approval named.
            $revision = hash('sha256', $origin->revision."\n".$codeOrigin->revision."\n".$snapshot->digests->code);
            $release = self::INSTALLED."/{$key}/".substr($revision, 0, 40);
            $receipt = new ModuleInstallReceipt(
                $key,
                $origin,
                $codeOrigin,
                $snapshot->digests,
                $release,
                $current === null ? '' : $current->release,
                CarbonImmutable::now()->toIso8601String(),
            );

            if ($current !== null && $current->isSameContentAs($receipt)) {
                return $current;
            }

            if ($current === null && $isUpdate) {
                throw ModuleInstallRefused::notInstalled($key);
            }

            if ($current !== null && ! $isUpdate) {
                throw ModuleInstallRefused::installedFrom($key, $current->origin->location);
            }

            // The whole candidate set is checked before anything becomes active; a duplicate key refuses it.
            $candidates = [...$shipped, ...$this->definitionsBut($key), $snapshot->definition];
            IntegrationRegistry::of($candidates, new ManifestProvider());
            $this->writeRelease($snapshot, $release, $receipt);
            $this->writeIndex([...$index, $key => $receipt]);

            return $receipt;
        };

        return $this->files->locked($this->path(self::LOCK), $publishing);
    }

    /**
     * @return list<IntegrationDefinition>
     */
    private function definitionsBut(string $key): array
    {
        return array_values(array_filter(
            $this->definitions(),
            fn (IntegrationDefinition $definition) => $definition->key !== $key,
        ));
    }

    private function writeRelease(ModuleSnapshot $snapshot, string $release, ModuleInstallReceipt $receipt): void
    {
        if ($this->files->isFolder($this->path($release))) {
            return;
        }

        $staging = $this->path(self::STAGING.'/'.Str::ulid());

        foreach ($snapshot->files as $relative => $bytes) {
            $file = $staging->child($relative);
            $this->files->makeFolder($file->parent(), Permissions::Shared);
            $this->files->create($file, $bytes);
        }

        $this->files->create($staging->child('receipt.json'), self::json($receipt->snapshot()));
        $this->files->makeFolder($this->path($release)->parent(), Permissions::Shared);
        $this->files->move($staging, $this->path($release));
    }

    /**
     * @param  array<string, ModuleInstallReceipt>  $index
     */
    private function writeIndex(array $index): void
    {
        $next = $this->path(self::INDEX.'.next');
        $receipts = array_map(fn (ModuleInstallReceipt $receipt) => $receipt->snapshot(), $index);
        $this->files->write($next, self::json($receipts));
        $this->files->move($next, $this->path(self::INDEX));
    }

    /**
     * @param  array<string, mixed>  $value
     */
    private static function json(array $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
    }

    private function path(string $relative): FilePath
    {
        return FilePath::in(Place::Integrations, $relative);
    }
}
