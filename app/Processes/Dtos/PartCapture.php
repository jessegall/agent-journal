<?php

declare(strict_types=1);

namespace App\Processes\Dtos;

use App\Processes\Enums\CaptureStatus;
use Spatie\LaravelData\Dto;

/**
 * The capture state one part's output was found in when it was checked against its checksums.
 */
final class PartCapture extends Dto
{
    public function __construct(public readonly string $partId, public readonly CaptureStatus $status) {}
}
