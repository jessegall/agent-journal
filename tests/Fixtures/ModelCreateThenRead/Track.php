<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelCreateThenRead;

use Illuminate\Database\Eloquent\Model;

final class Track extends Model
{
    public static function createFor(string $name): self
    {
        $track = new self();
        $track->setAttribute('name', $name);
        $track->save();

        return $track;
    }
}
