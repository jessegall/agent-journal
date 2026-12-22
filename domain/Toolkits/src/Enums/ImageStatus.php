<?php

declare(strict_types=1);

namespace Domain\Toolkits\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Http\Enums\StateTone;

/**
 * Where an image stands: never built, building since Build was pressed, ready on its last build, or failed while its
 * last good build stays in use.
 */
enum ImageStatus: string
{
    use ComparesSelf;

    case NotBuilt = 'not_built';
    case Building = 'building';
    case Ready = 'ready';
    case Failed = 'failed';

    /**
     * What an image of the status is called on a screen.
     */
    public function label(): string
    {
        return __("toolkits.image_states.{$this->value}");
    }

    /**
     * The tone the status is shown in.
     */
    public function tone(): StateTone
    {
        return match ($this) {
            self::NotBuilt => StateTone::Quiet,
            self::Building => StateTone::Busy,
            self::Ready => StateTone::Good,
            self::Failed => StateTone::Danger,
        };
    }
}
