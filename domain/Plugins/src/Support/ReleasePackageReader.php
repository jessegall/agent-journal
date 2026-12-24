<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Plugins\Models\PluginRelease;
use Illuminate\Filesystem\Filesystem;

/**
 * Reads the files of an approved release from the copy kept when it was staged.
 */
final readonly class ReleasePackageReader
{
    public function __construct(private PluginReleaseDisk $releases, private Filesystem $disk) {}

    /**
     * The files of the release; none when it is not approved, its files are gone or they changed since.
     *
     * @param  PluginRelease  $release
     * @return Option<PluginPackage>
     */
    public function packageOf(PluginRelease $release): Option
    {
        if (! $release->isUsable() || ! $this->releases->holds($release->digest)) {
            return new None();
        }

        $package = PluginPackage::of($this->releases->folderOf($release->digest), $this->disk);

        if (! hash_equals($release->digest, $package->digest($this->disk))) {
            return new None();
        }

        return new Some($package);
    }
}
