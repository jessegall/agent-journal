<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery;

use App\Http\Pages\PageObject;
use Spatie\LaravelData\Attributes\Computed;

/**
 * Its live fields are a clock reading and a hash of what is shown, so they change with no change to the data.
 */
final class ClockPage extends PageObject
{
    public function __construct(public readonly string $note) {}

    #[Computed]
    public string $stamp {
        get => (string) hrtime(true);
    }

    #[Computed]
    public string $digest {
        get => md5($this->note);
    }

    public function component(): string
    {
        return 'native/Clock';
    }
}
