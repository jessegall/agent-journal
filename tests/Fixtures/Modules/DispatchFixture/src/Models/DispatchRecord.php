<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\DispatchFixture\Models;

use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Tests\Fixtures\Modules\DispatchFixture\Policies\DispatchFixturePolicy;

/**
 * A deck of cards, the class-level subject of the Cards commands; it is never stored, only its class is named.
 */
#[UsePolicy(DispatchFixturePolicy::class)]
final class DispatchRecord extends Model {}
