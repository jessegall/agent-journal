<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Help\Contracts\HelpSource;
use App\Engine\Help\HelpFolder;
use App\Engine\Options\Some;
use App\Enums\Icon;
use Override;

/**
 * Brings the help pages of the plugins that are on: the Markdown files in the help folder of their package, under the
 * name of the plugin.
 */
final readonly class PluginHelpSource implements HelpSource
{
    /**
     * The folder of a package that holds its help.
     */
    private const string FOLDER = 'help/';

    public function __construct(private SwitchedOnPluginReader $plugins, private ReleasePackageReader $packages) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function folders(): array
    {
        $folders = [];

        foreach ($this->plugins->plugins() as $plugin) {
            $package = $plugin->release->usableDigest()
                ->flatMap($this->packages->packageOf(...))
                ->filter(self::hasHelp(...));

            foreach ($package as $usable) {
                $folders[] = new HelpFolder(
                    "{$usable->folder}/".rtrim(self::FOLDER, '/'),
                    PluginToolGroupSource::keyOf($plugin->root->key),
                    $usable->manifest->name,
                    new Some(Icon::Plug),
                );
            }
        }

        return $folders;
    }

    /**
     * Whether the package names a file in its help folder.
     */
    private static function hasHelp(PluginPackage $package): bool
    {
        return array_any($package->manifest->files, str_starts_with(?, self::FOLDER));
    }
}
