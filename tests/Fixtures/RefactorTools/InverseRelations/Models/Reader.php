<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\InverseRelations\Models;

use Illuminate\Database\Eloquent\Model;

final class Reader extends Model
{
    public function name(): string
    {
        return 'reader';
    }
}
