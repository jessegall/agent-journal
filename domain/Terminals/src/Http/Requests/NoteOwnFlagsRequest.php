<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Http\Middleware\ActAsDriverRun;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A launcher reporting that the user started the driver of its authenticated run with flags of their own.
 */
#[Scoped]
final class NoteOwnFlagsRequest extends FormRequest
{
    /**
     * The run authenticated by the terminal route's middleware.
     */
    public function run(): DriverRunContract
    {
        return ActAsDriverRun::runOf($this);
    }
}
