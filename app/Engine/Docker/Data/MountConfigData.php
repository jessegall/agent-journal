<?php

declare(strict_types=1);

namespace App\Engine\Docker\Data;

use App\Engine\Data\JournalData;
use App\Engine\Docker\Dtos\Mount;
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
    ) {}

    /**
     * The mount as Docker's configuration states it.
     */
    public static function fromMount(Mount $mount): self
    {
        $source = self::sourceOf($mount);
        $bindOptions = self::bindOptionsOf($mount);

        return new self($mount->type, $source, $mount->target, $mount->isReadOnly, $bindOptions);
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
