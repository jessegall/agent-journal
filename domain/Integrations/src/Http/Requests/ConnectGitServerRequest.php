<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Http\Requests\Concerns\ReadsSignInAnswers;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * What someone filled in to connect a Git server.
 */
#[Scoped]
final class ConnectGitServerRequest extends FormRequest
{
    use ReadsSignInAnswers;
}
