<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Scoped;

/**
 * The request of the list of processes in the settings.
 */
#[Scoped]
class SettingProcessesRequest extends SettingRequest
{
    /**
     * The id of the process that stands open in the list; none for the list alone.
     *
     * @return Option<string>
     */
    public function openedId(): Option
    {
        return new None();
    }
}
