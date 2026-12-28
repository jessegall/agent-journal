<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Http\Middleware\ActAsDriverRun;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A terminal driver asking for the context window of its authenticated run.
 */
#[Scoped]
final class ShowContextWindowRequest extends FormRequest
{
    /**
     * The run authenticated by the terminal route's middleware.
     */
    public function run(): DriverRunContract
    {
        return ActAsDriverRun::runOf($this);
    }
}
