<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OptionPropertyWrites;

use Illuminate\Database\Eloquent\Model;

/**
 * A lamp whose room may be missing.
 *
 * @property string $id
 * @property-read \App\Engine\Options\ClearableOption<string> $room
 * @property-write string|\App\Engine\Options\Option<string> $room
 * @property-read \App\Engine\Options\ClearableOption<string> $lit_at
 * @property-write string|\App\Engine\Options\Option<string>|\DateTimeInterface $lit_at
 */
final class Lamp extends Model {}
