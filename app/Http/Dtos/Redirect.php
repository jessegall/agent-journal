<?php

declare(strict_types=1);

namespace App\Http\Dtos;

use App\Processes\Dtos\HereDocument;
use App\Processes\Dtos\Word;
use App\Processes\Grammar\Dtos\SourceRange;
use App\Shell\Enums\RedirectType;
use Spatie\LaravelData\Dto;

/**
 * One redirect of a command, in the order written: its descriptor, what it does, and its target word or here-document.
 *
 * @deprecated
 */
final class Redirect extends Dto
{
    public function __construct(
        public readonly int $descriptor,
        public readonly RedirectType $type,
        public readonly Word|HereDocument $target,
        public readonly SourceRange $range,
    ) {}
}
