<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Filesystem\Filesystem;

/**
 * Reads the files of an approved release from the copy kept when it was staged.
 */
final readonly class ReleasePackageReader
{
    public function __construct(private PluginReleaseDisk $releases, private Filesystem $disk) {}

    /**
     * The files of the release with the digest; none when they are gone or changed since.
     *
     * @param  string  $digest
     * @return Option<PluginPackage>
     */
    public function packageOf(string $digest): Option
    {
        if (! $this->releases->holds($digest)) {
            return new None();
        }

        $package = PluginPackage::of($this->releases->folderOf($digest), $this->disk);

        if (! hash_equals($digest, $package->digest($this->disk))) {
            return new None();
        }

        return new Some($package);
    }
}
