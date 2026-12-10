<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\InverseRelations\Models;

use Illuminate\Database\Eloquent\Model;

final class Shelf extends Model
{
    public function label(): string
    {
        return 'shelf';
    }
}
