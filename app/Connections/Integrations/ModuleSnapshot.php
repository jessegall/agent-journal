<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationRefused;
use App\Connections\Integrations\Declarations\ScriptDeclaration;
use App\Connections\Integrations\Values\ModuleDigests;
use App\Files\Contracts\Files;
use App\Files\Enums\EntryType;
use App\Files\Values\Depth;
use App\Values\FilePath;

/**
 * The exact contents of one module read before it is installed: its manifest and its src and scripts files, with the
 * two digests an approval names. Its .git folder is left out; a link, a submodule, a file that changes while read, a
 * file past the limits or a runnable file outside src and the declared scripts refuses the whole snapshot.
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
    private function __construct(
        public IntegrationDefinition $definition,
        public ModuleDigests $digests,
        public array $files,
    ) {}

    public static function of(Files $files, FilePath $folder): self
    {
        return self::checked($folder->name(), self::filesOf($files, $folder));
    }

    /**
     * This module with its code taken from a separately hosted wrapper's folder: only the wrapper's src files and the
     * scripts the definition declares are taken, and a definition folder that holds code of its own is refused, so the
     * code digest names exactly the wrapper's code.
     */
    public function withWrapper(Files $files, FilePath $code): self
    {
        $scripts = array_map(fn (ScriptDeclaration $script) => $script->path, $this->definition->scripts);
        $own = array_filter(array_keys($this->files), fn (string $path) => self::isCodePath($path, $scripts));

        if ($own !== []) {
            $reason = 'its definition folder holds code beside its wrapper';

            throw IntegrationRefused::unreadable($this->definition->key, $reason);
        }

        $wrapper = array_filter(
            self::filesOf($files, $code),
            fn (string $path) => self::isCodePath($path, $scripts),
            ARRAY_FILTER_USE_KEY,
        );

        $contents = [
            ...$this->files,
            ...$wrapper,
        ];

        ksort($contents);

        return self::checked($this->definition->key, $contents);
    }

    /**
     * @return array<string, string>
     */
    private static function filesOf(Files $files, FilePath $folder): array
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
                [$files, $bytes] = [
                    self::MOST_FILES,
                    self::MOST_BYTES,
                ];

                throw IntegrationRefused::unreadable($folder->name(), "it is larger than {$files} files or {$bytes} bytes");
            }

            $contents[$relative] = $files->readAtMost($entry->path, self::MOST_BYTES);

            if ($files->stat($entry->path)->key() !== $before->key()) {
                throw IntegrationRefused::unreadable($folder->name(), "{$relative} changed while it was read");
            }
        }

        ksort($contents);

        return $contents;
    }

    /**
     * What the operator sees before installing: the exact digests, what code would run and where its credentials go.
     *
     * @return list<string>
     */
    public function description(): array
    {
        $definition = $this->definition;
        $code = $definition->isDataOnly() ? 'none: the shared provider runs its manifest' : implode(', ', $definition->code());
        $addresses = [];

        foreach ($definition->addresses->hosted as $name => $address) {
            $addresses[] = "{$name} {$address}";
        }

        return [
            "Module {$definition->key} ({$definition->label})",
            "Manifest digest {$this->digests->manifest}",
            "Code digest {$this->digests->code}",
            "Code it runs: {$code}",
            'Hosted addresses: '.implode(', ', $addresses),
            'Self-hosted: '.($definition->addresses->supportsSelfHosting() ? 'at the address an owner enters' : 'no'),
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

        $definition = IntegrationDefinition::fromPackage($manifest);
        $scripts = array_map(fn (ScriptDeclaration $script) => $script->path, $definition->scripts);
        $code = [];

        foreach ($contents as $path => $bytes) {
            if (self::isCodePath($path, $scripts)) {
                $code[] = $path."\0".hash('sha256', $bytes);
            } elseif ($path !== ModuleLoader::MANIFEST && ! self::isDocumentation($path)) {
                throw IntegrationRefused::unreadable($definition->key, "{$path} is not its manifest, code or documentation");
            }
        }

        return new self(
            $definition,
            new ModuleDigests(hash('sha256', $manifest), hash('sha256', implode("\n", $code))),
            $contents,
        );
    }

    /**
     * @param  list<string>  $scripts
     */
    private static function isCodePath(string $path, array $scripts): bool
    {
        return (str_starts_with($path, 'src/') && str_ends_with($path, '.php')) || in_array($path, $scripts, true);
    }

    private static function isDocumentation(string $path): bool
    {
        return preg_match(self::DOCUMENTATION, $path) === 1 && preg_match(self::RUNNABLE, $path) !== 1;
    }
}
