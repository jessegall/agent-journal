<?php

declare(strict_types=1);

namespace Domain\Artifacts\Dto;

use App\Engine\Data\JournalDto;

/**
 * The key that opens a copy for its maker's preview, by its digest.
 */
final class PreviewKey extends JournalDto
{
    public function __construct(public readonly string $digest) {}
}
