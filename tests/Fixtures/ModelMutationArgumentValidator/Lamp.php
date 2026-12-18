<?php

declare(strict_types=1);

namespace Tests\Fixtures\ModelMutationArgumentValidator;

use App\Engine\Options\Option;
use Illuminate\Database\Eloquent\Model;

final class Lamp extends Model
{
    public function moveTo(string $roomId): void
    {
        $this->save();
    }

    public function moveInto(Room $room): void
    {
        $this->save();
    }

    public function rename(LampData $data, string $label): void
    {
        $this->save();
    }

    public function dim(int $percent): void
    {
        $this->save();
    }

    public function roomName(string $roomId): string
    {
        return $roomId;
    }

    /**
     * @param  Option<string>  $hook
     */
    public function hang(Option $hook): void
    {
        $this->hook_id = $hook->get();
        $this->save();
    }
}
