<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\CommandData;
use Domain\Projects\Enums\FolderMode;

/**
 * What the actor chooses to work in: the project's own folder or a separate copy.
 */
final class CreateProjectCheckoutData extends CommandData
{
    public function __construct(
        public readonly FolderMode $mode,
    ) {}

    /**
     * The values, checked by their rules.
     */
    public static function new(FolderMode $mode): static
    {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The value with only its mode given.
     */
    public static function fromFolderMode(FolderMode $mode): self
    {
        return self::new($mode);
    }
}
