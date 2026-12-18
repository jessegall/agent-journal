<?php

declare(strict_types=1);

namespace Tests\Fixtures\LooseValueOrder;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A lamp whose dim takes a loose value before its Data; its other methods keep the order or have none to keep.
 */
final class Lamp extends Model
{
    public function dim(Room $room, int $lowestPercent, LampData $data): void
    {
        $this->save();
    }

    public function brighten(Room $room, LampData $data, int $highestPercent): void
    {
        $this->save();
    }

    public function moveTo(Room $room, int $seconds): void
    {
        $this->save();
    }

    public function replaceBy(self $lamp, LampData $data): void
    {
        $this->save();
    }

    /**
     * @param  Builder<self>  $query
     * @param  LampData  $data
     * @return void
     */
    #[Scope]
    protected function namedAs(Builder $query, LampData $data): void
    {
        $query->where('name', $data->name);
    }

    public static function create(string $id, LampData $data): self
    {
        return new self();
    }
}
