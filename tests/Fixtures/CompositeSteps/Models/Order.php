<?php

declare(strict_types=1);

namespace Tests\Fixtures\CompositeSteps\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A model with two transitions: shipping it and unpacking it.
 *
 * @property bool $shipped
 * @property bool $packed
 */
final class Order extends Model
{
    public function ship(): void
    {
        $this->shipped = true;
        $this->save();
    }

    public function unpack(): void
    {
        $this->packed = false;
        $this->save();
    }
}
