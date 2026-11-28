<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Contracts\Refusals\StartRefusal;
use App\Sessions\Enums\StartRefusalType;
use RuntimeException;

/**
 * A required container start whose image is not the verified agent image; it names the image it refused.
 */
final class ImageUnverified extends RuntimeException implements StartRefusal
{
    private function __construct(public readonly string $imageReference)
    {
        parent::__construct("The agent image {$imageReference} is not the verified one. Nothing was started.");
    }

    public static function because(string $imageReference): self
    {
        return new self($imageReference);
    }

    public function reason(): StartRefusalType
    {
        return StartRefusalType::ImageUnverified;
    }
}
