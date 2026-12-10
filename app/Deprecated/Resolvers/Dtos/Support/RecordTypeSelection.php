<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Dtos\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * A record and a type of record, whose links between them a caller asks about.
 *
 * @deprecated
 */
final readonly class RecordTypeSelection
{
    public function __construct(
        public Model $record,
        public string $type,
    ) {}
}
