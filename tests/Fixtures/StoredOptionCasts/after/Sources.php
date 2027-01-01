<?php

declare(strict_types=1);

namespace Tests\Fixtures\StoredOptionCasts;

use App\Engine\Options\ClearableOption;
use App\Engine\States\ActorState;
use Illuminate\Database\Eloquent\Model;

final class Run extends Model
{
    protected function casts(): array
    {
        return [
            'image' => ClearableOption::asCast(DriverImageData::class),
        ];
    }
}

final class Running extends ActorState
{
    /** @var list<StateValue> */
    public array $values = [];

    private OnlySent $privateValue;

    public static OnlySent $staticValue;
}

final readonly class RunChanged
{
    public function __construct(public OnlySent $answer) {}
}

final class RunPage
{
    public function casts(): array
    {
        return [OnlySent::class];
    }
}

final readonly class RunJob
{
    public function __construct(public OnlySent $answer) {}
}
