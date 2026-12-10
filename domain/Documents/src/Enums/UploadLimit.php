<?php

declare(strict_types=1);

namespace Domain\Documents\Enums;

/**
 * The most bytes a text upload holds in all, and the most one of its chunks holds.
 *
 * @deprecated
 */
enum UploadLimit: int
{
    case Total = 2 * 1024 * 1024;
    case Chunk = 48 * 1024;
}
