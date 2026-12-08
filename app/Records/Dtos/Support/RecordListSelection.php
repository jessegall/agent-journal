<?php

declare(strict_types=1);

namespace App\Records\Dtos\Support;

use App\Support\Data\RecordIdentity;

/**
 * The records a caller asks about, by their identities.
 */
final readonly class RecordListSelection
{
    /**
     * @param  list<RecordIdentity>  $records
     */
    public function __construct(public array $records) {}
}
