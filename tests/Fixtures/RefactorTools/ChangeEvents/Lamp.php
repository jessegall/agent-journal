<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ChangeEvents;

use App\Engine\Bus\Concerns\RaisesEvents;
use Illuminate\Database\Eloquent\Model;

/**
 * A lamp whose dim raises the general event, where an event of its own says what happened.
 */
final class Lamp extends Model
{
    use RaisesEvents;

    public function updateWith(): void
    {
        $this->save();

        $this->raise(new LampUpdated());
    }

    public function dim(): void
    {
        $this->save();

        $this->raise(new LampUpdated());
    }

    public function light(): void
    {
        $this->save();

        $this->raise(new LampLit());
    }
}
