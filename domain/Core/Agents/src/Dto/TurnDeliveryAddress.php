<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;

/**
 * The delivery and version a command can address.
 */
final class TurnDeliveryAddress extends JournalDto
{
    public function __construct(public readonly string $id, public readonly int $version) {}
}
