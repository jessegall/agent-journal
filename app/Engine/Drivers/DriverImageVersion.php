<?php

declare(strict_types=1);

namespace App\Engine\Drivers;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerLimit;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\Enums\ImageResumeBlock;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Str;

/**
 * Compares the driver versions actually installed in images before a conversation moves between them.
 */
final readonly class DriverImageVersion
{
    public function __construct(private ShortLivedContainerRunner $containers, private Repository $cache) {}

    /**
     * Why the conversation keeps its old image; none when the other image has the same version or a later one, as a
     * driver goes on with the conversations of its earlier versions.
     */
    public function resumeBlock(
        AccountProvider $provider,
        DriverImageData $previous,
        DriverImageData $candidate,
    ): ImageResumeBlock {
        $executable = $provider->executableName();
        $before = $this->versionOf($previous, $executable);
        $after = $this->versionOf($candidate, $executable);

        if ($before->isEmpty() || $after->isEmpty()) {
            return ImageResumeBlock::VersionUnknown;
        }

        if ($before->isSameAs($after) || self::isLater($after->get(), $before->get())) {
            return ImageResumeBlock::None;
        }

        return ImageResumeBlock::VersionChanged;
    }

    /**
     * Whether the driver in the image prints exactly the version.
     */
    public function hasVersion(AccountProvider $provider, DriverImageData $image, string $version): bool
    {
        return $this->versionOf($image, $provider->executableName())
            ->map(self::numberIn(...))
            ->select($version)
            ->isDefined();
    }

    /**
     * Whether the first of two printed versions is the later one.
     */
    private static function isLater(string $printed, string $other): bool
    {
        return version_compare(self::numberIn($printed), self::numberIn($other), '>');
    }

    /**
     * The number in what a driver prints about its version, such as 2.1.357 in "2.1.357 (Claude Code)".
     */
    private static function numberIn(string $printed): string
    {
        return Str::match('/\d+(?:\.\d+)+/', $printed);
    }

    /**
     * The version reported by the driver in the image, with successful checks reused by image digest.
     *
     * @param  DriverImageData  $image
     * @param  string  $executable
     * @return Option<string>
     */
    private function versionOf(DriverImageData $image, string $executable): Option
    {
        $key = "driver-image-version:{$image->machine}:{$image->imageDigest}:{$executable}";
        $cached = $this->cache->get($key);

        if (is_string($cached)) {
            return new Some($cached);
        }

        $version = $this->printed($image, [$executable, '--version']);

        foreach ($version as $found) {
            $this->cache->put($key, $found, 86400);
        }

        return $version;
    }

    /**
     * The names of the models the driver in the image lists; nothing for a driver whose names always pick the newest.
     *
     * @param  AccountProvider  $provider
     * @param  DriverImageData  $image
     * @return list<string>
     */
    public function modelsIn(AccountProvider $provider, DriverImageData $image): array
    {
        $command = $provider->models()->listCommand();

        if ($command === []) {
            return [];
        }

        return $this->printed($image, $command)
            ->map(static fn (string $names): array => preg_split('/\s+/', $names, flags: PREG_SPLIT_NO_EMPTY) ?: [])
            ->getOrElse([]);
    }

    /**
     * What a command prints in a short offline check of the image, without the agent's account or files; none when it
     * fails or prints nothing.
     *
     * @param  DriverImageData  $image
     * @param  list<string>  $command
     * @return Option<string>
     */
    private function printed(DriverImageData $image, array $command): Option
    {
        $name = 'journal-check-version-'.Str::lower((string) Str::ulid());
        $limit = ContainerLimit::of(1.0, 1);
        $start = new ContainerStart($image->imageDigest, $name, $command)->isolatedWithin($limit);
        $printed = [];

        try {
            $exit = $this->containers->probeImage($start, 15, static function (string $piece) use (&$printed): void {
                $printed[] = $piece;
            });
        } catch (ConnectionException|RequestException $failure) {
            report($failure);

            return new None();
        }

        $text = trim(implode($printed));

        if ($exit->select(0)->isDefined()) {
            return Option::fromValue($text);
        }

        return new None();
    }
}
