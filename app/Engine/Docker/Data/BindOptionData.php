<?php

declare(strict_types=1);

namespace App\Engine\Docker\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\MapOutputName;

/**
 * The options of a bind mount: a non-recursive bind shows the container only the folder it was given.
 */
final class BindOptionData extends JournalData
{
    public function __construct(
        #[MapOutputName('NonRecursive')]
        public readonly bool $isNonRecursive,
    ) {}
}
