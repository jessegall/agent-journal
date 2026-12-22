<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use Domain\Terminals\Http\Requests\Concerns\ParsesSwitchKey;
use Domain\Terminals\Http\Requests\Concerns\ParsesTypingSupport;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A terminal asking for the settings of its run, with the key it switches with.
 */
#[Scoped]
final class ShowSettingsMenuRequest extends FormRequest
{
    use ParsesSwitchKey;
    use ParsesTypingSupport;
}
