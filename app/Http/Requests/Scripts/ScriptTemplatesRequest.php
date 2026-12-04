<?php

declare(strict_types=1);

namespace App\Http\Requests\Scripts;

use App\Http\Requests\Web\Concerns\ReadsRouteValue;
use Illuminate\Foundation\Http\FormRequest;

final class ScriptTemplatesRequest extends FormRequest
{
    use ReadsRouteValue;

    /**
     * Whether the address is the built-in examples view or one example in it.
     */
    public function showsExamples(): bool
    {
        return $this->routeIs('scripts.examples', 'scripts.example');
    }

    /**
     * The template or example the address opens beside the list, or '' for none.
     */
    public function template(): string
    {
        if ($this->hasRouteValue('example')) {
            return $this->routeText('example');
        }

        if ($this->hasRouteValue('template')) {
            return $this->routeText('template');
        }

        return '';
    }
}
