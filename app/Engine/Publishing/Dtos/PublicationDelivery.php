<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Dtos;

use App\Engine\Data\JournalDto;
use App\Engine\Publishing\Enums\PublicationMode;

/**
 * The delivery of an agent's files a new version is made for, by the number it was asked for under.
 */
final class PublicationDelivery extends JournalDto
{
    private function __construct(public readonly int $requestNumber, public readonly PublicationMode $mode) {}

    /**
     * The delivery of that number, published by hand or by itself.
     */
    public static function of(int $requestNumber, PublicationMode $mode): self
    {
        return new self($requestNumber, $mode);
    }
}
