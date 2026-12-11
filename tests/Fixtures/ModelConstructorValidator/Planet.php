<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelConstructorValidator;

use Illuminate\Database\Eloquent\Model;

final class Planet extends Model
{
    public static function make(string $name): self
    {
        $planet = new self();
        $planet->name = $name;
        $planet->save();

        return $planet;
    }
}
