<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelConstructorArgumentValidator;

use App\Engine\Options\Option;
use Illuminate\Database\Eloquent\Model;

final class Lamp extends Model
{
    public static function create(LampData $data, string $roomId, Option $ownerId): self
    {
        return new self();
    }

    public static function createOnShelf(Shelf $shelf, Option $room, LampData $data): self
    {
        return new self();
    }

    public function moveTo(string $roomId): void {}
}
