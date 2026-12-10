<?php

declare(strict_types=1);

namespace App\Records\Dtos\Support;

use App\Support\Resolver\RecordPage;

/**
 * One page of the records a caller reads, with no other choice.
 *
 * @deprecated
 */
final readonly class RecordPageSelection
{
    public function __construct(public RecordPage $page) {}
}
