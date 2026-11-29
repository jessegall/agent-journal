<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationRefused;
use App\Connections\Integrations\Values\ModuleDigests;
use App\Files\Contracts\Files;
use App\Files\Enums\EntryType;
use App\Files\Values\Depth;
use App\Values\FilePath;

/**
 * The exact contents of one module, read from a supplied folder before it is installed: its manifest and the files of
 * its src and scripts folders, with the two digests an approval names. The folder may be an uncommitted checkout; its
 * .git folder is left out, and a link, a submodule, a file that changes while it is read, a file past the limits or a
 * runnable file outside src and the declared scripts refuses the whole snapshot.
 */
final readonly class ModuleSnapshot
{
    private const int MOST_FILES = 200;

    private const int MOST_BYTES = 2_097_152;

    // Files a package may carry beside its manifest and code: its documentation.
    private const string DOCUMENTATION = '~^([A-Za-z0-9._-]+\.(md|txt)|LICENSE|LICENCE|NOTICE)$~';

    private const string RUNNABLE = '~\.(php|phar|phtml|sh|bash|py|js|mjs|cjs|rb|pl)$~i';

    /**
     * @param  array<string, string>  $files  each file's bytes by its path relative to the module's root
     */
    private function __construct(public IntegrationDefinition $definition, public ModuleDigests $digests, public array $files) {}

    public static function of(Files $files, FilePath $folder): self
    {
        $contents = [];
        $bytes = 0;

        foreach ($files->list($folder, new Depth(Depth::LEVEL_LIMIT)) as $entry) {
            $relative = substr($entry->path->relative, strlen($folder->relative) + 1);

            if ($relative === '.git' || str_starts_with($relative, '.git/')) {
                continue;
            }

            if ($relative === '.gitmodules') {
                throw IntegrationRefused::unreadable($folder->name(), 'it holds Git submodules');
            }

            if ($entry->type === EntryType::Link) {
                throw IntegrationRefused::unreadable($folder->name(), "{$relative} is a link");
            }

            if ($entry->type === EntryType::Folder) {
                continue;
            }

            $before = $files->stat($entry->path);
            $bytes += $before->size;

            if (count($contents) >= self::MOST_FILES || $bytes > self::MOST_BYTES) {
                throw IntegrationRefused::unreadable($folder->name(), 'it is larger than '.self::MOST_FILES.' files or '.self::MOST_BYTES.' bytes');
            }

            $contents[$relative] = $files->readAtMost($entry->path, self::MOST_BYTES);

            if ($files->stat($entry->path)->key() !== $before->key()) {
                throw IntegrationRefused::unreadable($folder->name(), "{$relative} changed while it was read");
            }
        }

        ksort($contents);

        return self::checked($folder->name(), $contents);
    }

    /**
     * What the operator sees before installing: the exact digests, what code would run and where its credentials go.
     *
     * @return list<string>
     */
    public function description(): array
    {
        $definition = $this->definition;
        $code = $definition->isDataOnly()
            ? 'none: the shared provider runs its manifest'
            : implode(', ', [$definition->provider, ...array_map(fn ($handler) => $handler->class, $definition->handlers), ...array_map(fn ($script) => $script->path, $definition->scripts)]);

        return [
            "Module {$definition->key} ({$definition->label})",
            "Manifest digest {$this->digests->manifest}",
            "Code digest {$this->digests->code}",
            "Code it runs: {$code}",
            'Hosted addresses: '.implode(', ', array_map(fn ($name, $address) => "{$name} {$address}", array_keys($definition->addresses->hosted), $definition->addresses->hosted)),
            'Self-hosted: '.($definition->addresses->supportsSelfHosting() ? 'yes, at the address an owner enters' : 'no'),
            'Capabilities: '.implode(', ', $definition->capabilities),
        ];
    }

    /**
     * @param  array<string, string>  $contents
     */
    private static function checked(string $folderName, array $contents): self
    {
        $manifest = $contents[ModuleLoader::MANIFEST]
            ?? throw IntegrationRefused::unreadable($folderName, 'its folder holds no '.ModuleLoader::MANIFEST.' file');
        $key = json_decode($manifest, true)['key'] ?? $folderName;
        $definition = IntegrationDefinition::fromManifest(is_string($key) ? $key : $folderName, $manifest);
        $scripts = array_map(fn ($script) => $script->path, $definition->scripts);
        $code = [];

        foreach ($contents as $path => $bytes) {
            $isCode = (str_starts_with($path, 'src/') && str_ends_with($path, '.php')) || in_array($path, $scripts, true);

            if ($isCode) {
                $code[] = $path."\0".hash('sha256', $bytes);
            } elseif ($path !== ModuleLoader::MANIFEST && (preg_match(self::RUNNABLE, $path) === 1 || preg_match(self::DOCUMENTATION, $path) !== 1)) {
                throw IntegrationRefused::unreadable($definition->key, "{$path} is neither its manifest, its code nor its documentation");
            }
        }

        return new self(
            $definition,
            new ModuleDigests(hash('sha256', $manifest), hash('sha256', implode("\n", $code))),
            $contents,
        );
    }
}
