<?php

declare(strict_types=1);

namespace App\Engine\Docker\Data;

use App\Engine\Data\JournalData;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Enums\MountType;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Optional;

/**
 * One mount as the Engine API's HostConfigData.Mounts takes it: an empty folder has no source, and a bind never takes
 * along the mounts under its source.
 */
final class MountConfigData extends JournalData
{
    public function __construct(
        #[MapOutputName('Type')]
        public readonly MountType $type,
        #[MapOutputName('Source')]
        public readonly string|Optional $source,
        #[MapOutputName('Target')]
        public readonly string $target,
        #[MapOutputName('ReadOnly')]
        public readonly bool $isReadOnly,
        #[MapOutputName('BindOptions')]
        public readonly BindOptionData|Optional $bindOptions,
        #[MapOutputName('VolumeOptions')]
        public readonly VolumeOptionData|Optional $volumeOptions,
    ) {}

    /**
     * The mount as Docker's configuration states it.
     */
    public static function fromMount(Mount $mount): self
    {
        $source = self::sourceOf($mount);
        $bindOptions = self::bindOptionsOf($mount);
        $volumeOptions = self::volumeOptionsOf($mount);

        return new self(
            $mount->type,
            $source,
            $mount->target,
            $mount->isReadOnly,
            $bindOptions,
            $volumeOptions,
        );
    }

    /**
     * The mount's source, which a tmpfs mount has none of.
     */
    private static function sourceOf(Mount $mount): string|Optional
    {
        return match ($mount->type) {
            MountType::Tmpfs => Optional::create(),
            MountType::Bind, MountType::Volume => $mount->source,
        };
    }

    /**
     * The options of a volume mount that shows one folder of the volume, none for any other mount.
     */
    private static function volumeOptionsOf(Mount $mount): VolumeOptionData|Optional
    {
        return $mount->subpath->map(self::volumeOptionsFor(...))->getOrElse(Optional::create());
    }

    /**
     * The options that show the folder of a volume and copy nothing into it.
     */
    private static function volumeOptionsFor(string $subpath): VolumeOptionData
    {
        return VolumeOptionData::from(['subpath' => $subpath, 'isNoCopy' => true]);
    }

    /**
     * The bind options of a bind mount, none for the other types.
     */
    private static function bindOptionsOf(Mount $mount): BindOptionData|Optional
    {
        return match ($mount->type) {
            MountType::Bind => BindOptionData::from(['isNonRecursive' => true]),
            MountType::Volume, MountType::Tmpfs => Optional::create(),
        };
    }
}
