<?php

declare(strict_types=1);

namespace Tests\Fixtures\JournalModels\Resources;

use Spatie\LaravelData\Resource;

/**
 * A kept record as it is sent out.
 */
final class KeptRecordResource extends Resource
{
    public function __construct(public readonly string $id) {}
}
