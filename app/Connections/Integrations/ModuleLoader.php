<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\IntegrationRefused;
use App\Files\Contracts\Files;
use App\Files\Enums\EntryType;
use App\Files\Enums\Place;
use App\Values\FilePath;

/**
 * Reads the modules of an integration root: each immediate folder is one module with its integration.json. A folder
 * whose name starts with a dot, such as the installed snapshots, is the installer's own; links are refused, and no
 * module's PHP is loaded here.
 */
final readonly class ModuleLoader
{
    public const string MANIFEST = 'integration.json';

    // The modules the journal ships and the ones authored beside them, in the project's integration folder.
    public const string SHIPPED_ROOT = 'integration';

    // A manifest is a short declaration; a larger file is refused rather than read.
    private const int LARGEST_MANIFEST_BYTES = 65536;

    public function __construct(private Files $files) {}

    /**
     * @return list<IntegrationDefinition>
     */
    public function shipped(): array
    {
        return $this->definitionsIn(FilePath::in(Place::Project, self::SHIPPED_ROOT));
    }

    /**
     * @return list<IntegrationDefinition>
     */
    public function definitionsIn(FilePath $root): array
    {
        if (! $this->files->isFolder($root)) {
            return [];
        }

        $definitions = [];

        foreach ($this->files->list($root) as $entry) {
            if (str_starts_with($entry->name(), '.')) {
                continue;
            }

            if ($entry->type !== EntryType::Folder) {
                throw IntegrationRefused::unreadable($entry->name(), 'it is not a folder');
            }

            $definitions[] = $this->definitionAt($entry->path, $entry->name());
        }

        return $definitions;
    }

    /**
     * Reads the module in the folder, whose key must be the one given: its folder's name, or an installed release's key.
     */
    public function definitionAt(FilePath $folder, string $module): IntegrationDefinition
    {
        $manifest = $folder->child(self::MANIFEST);

        if (! $this->files->exists($manifest) || $this->files->isLink($manifest)) {
            throw IntegrationRefused::unreadable($module, 'its folder holds no '.self::MANIFEST.' file');
        }

        if ($this->files->stat($manifest)->size > self::LARGEST_MANIFEST_BYTES) {
            $largest = self::LARGEST_MANIFEST_BYTES;

            throw IntegrationRefused::unreadable($module, "its manifest is larger than {$largest} bytes");
        }

        $json = $this->files->readAtMost($manifest, self::LARGEST_MANIFEST_BYTES);

        return IntegrationDefinition::fromManifest($module, $json);
    }
}
