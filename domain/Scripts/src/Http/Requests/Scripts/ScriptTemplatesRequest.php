<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Requests\Scripts;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * @deprecated
 */
#[Scoped]
final class ScriptTemplatesRequest extends FormRequest
{
    /**
     * Whether the address is the built-in examples view or one example in it.
     */
    public function showsExamples(): bool
    {
        return $this->routeIs('scripts.examples', 'scripts.example');
    }
}
