<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Dtos;

use App\Engine\Data\JournalDto;

/**
 * The delivery of an agent's files a new version is made for, by the number it was asked for under.
 */
final class PublicationDelivery extends JournalDto
{
    private function __construct(public readonly int $requestNumber) {}

    /**
     * The delivery of that number.
     */
    public static function of(int $requestNumber): self
    {
        return new self($requestNumber);
    }
}
