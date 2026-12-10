<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Assignments;

use App\Deprecated\Http\Requests\Assignments\Concerns\ParsesAssignmentInput;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Which record to show the holder of.
 *
 * @deprecated
 */
#[Scoped]
final class ShowAssignmentRequest extends FormRequest
{
    use ParsesAssignmentInput;

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return $this->recordRules();
    }
}
