<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Dtos;

use App\Deprecated\Processes\Dtos\HereDocument;
use App\Deprecated\Processes\Dtos\Word;
use App\Deprecated\Processes\Grammar\Dtos\SourceRange;
use App\Deprecated\Shell\Enums\RedirectType;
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
