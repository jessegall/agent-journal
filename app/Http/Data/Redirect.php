<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Processes\Data\HereDocument;
use App\Processes\Data\Word;
use App\Processes\Grammar\Data\SourceRange;
use App\Shell\Enums\RedirectType;
use Spatie\LaravelData\Data;

/**
 * One redirect of a command, in the order written: its descriptor, what it does, and its target word or here-document.
 */
final class Redirect extends Data
{
    public function __construct(
        public readonly int $descriptor,
        public readonly RedirectType $type,
        public readonly Word|HereDocument $target,
        public readonly SourceRange $range,
    ) {}
}
