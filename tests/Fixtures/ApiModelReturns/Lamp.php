<?php

declare(strict_types=1);

namespace Tests\Fixtures\ApiModelReturns;

use Illuminate\Database\Eloquent\Model;

/**
 * A lamp, the model of the fixture's domain.
 */
final class Lamp extends Model
{
    /**
     * The lamp as it is sent out.
     */
    public function asResource(): LampResource
    {
        return LampResource::from($this);
    }
}
