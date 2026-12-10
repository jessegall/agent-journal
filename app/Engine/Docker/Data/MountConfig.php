<?php

declare(strict_types=1);

namespace App\Engine\Docker\Data;

use App\Engine\Docker\Dtos\Mount;
use App\Engine\Docker\Enums\MountType;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use App\Engine\Docker\Data\BindOption;

/**
 * One mount as the Engine API's HostConfig.Mounts takes it: an empty folder has no source, and a bind never takes
 * along the mounts under its source.
 *
 * @deprecated
 */
final class MountConfig extends Data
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
        public readonly BindOption|Optional $bindOptions,
    ) {}

    public static function fromMount(Mount $mount): self
    {
        $source = self::sourceOf($mount);
        $bindOptions = self::bindOptionsOf($mount);

        return new self($mount->type, $source, $mount->target, $mount->isReadOnly, $bindOptions);
    }

    private static function sourceOf(Mount $mount): string|Optional
    {
        return match ($mount->type) {
            MountType::Tmpfs => Optional::create(),
            MountType::Bind, MountType::Volume => $mount->source,
        };
    }

    private static function bindOptionsOf(Mount $mount): BindOption|Optional
    {
        return match ($mount->type) {
            MountType::Bind => new BindOption(true),
            MountType::Volume, MountType::Tmpfs => Optional::create(),
        };
    }
}
