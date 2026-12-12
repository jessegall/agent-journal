<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Lexing\Dtos;

use App\Engine\Shell\Parsing\Dtos\HereDocument;
use Spatie\LaravelData\Dto;

/**
 * A here document whose delimiter is read and whose body starts after the next newline.
 */
final class WaitingHereDocument extends Dto
{
    public function __construct(
        public readonly HereDocument $hereDocument,
        public readonly int $redirectPosition,
    ) {}
}
