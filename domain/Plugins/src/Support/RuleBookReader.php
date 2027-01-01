<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Options\Option;
use Domain\Plugins\Dto\CheckerDescription;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Dto\RuleBook;
use Domain\Plugins\Models\PluginRelease;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Filesystem\Filesystem;

/**
 * Reads how a release describes the rules of its checker, from its exact copy as it was kept when staged.
 */
#[Scoped]
final readonly class RuleBookReader
{
    public function __construct(private PluginReleaseDisk $releases, private Filesystem $disk) {}

    /**
     * The rules of the release; a blank book when it describes none or its files are gone.
     */
    public function bookOf(PluginRelease $release): RuleBook
    {
        $folder = $this->releases->folderOf($release->digest);

        return PluginManifest::of($release->manifest)->checker
            ->flatMap(static fn (CheckerDescription $checker): Option => $checker->rulesFile)
            ->map(static fn (string $file): string => "{$folder}/{$file}")
            ->filter($this->disk->isFile(...))
            ->map(fn (string $path): RuleBook => RuleBook::fromJson((string) $this->disk->get($path)))
            ->getOrCall(RuleBook::blank(...));
    }
}
