<?php

declare(strict_types=1);

namespace App\Resolvers\Dtos\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * A record and the type and id of another record, whose links a caller asks about.
 */
final readonly class RecordKeySelection
{
    public function __construct(
        public Model $record,
        public string $type,
        public string $id,
    ) {}
}
