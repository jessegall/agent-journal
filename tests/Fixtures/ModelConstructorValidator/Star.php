<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelConstructorValidator;

use Illuminate\Database\Eloquent\Model;

final class Star extends Model
{
    public static function create(string $name): self
    {
        $star = new self();
        $star->name = $name;
        $star->save();

        return $star;
    }

    public static function findOrMake(string $name): self
    {
        $star = self::query()->where('name', $name)->first();

        if ($star !== null) {
            return $star;
        }

        $star = new self();
        $star->name = $name;
        $star->save();

        return $star;
    }

    public function rename(string $name): void
    {
        $this->name = $name;
        $this->save();
    }
}
