<?php

declare(strict_types=1);

namespace App\Http\Requests\Scripts;

use Illuminate\Foundation\Http\FormRequest;

final class ScriptTemplatesRequest extends FormRequest
{
    public function showsExamples(): bool
    {
        return $this->boolean('examples');
    }

    public function template(): string
    {
        return $this->string('template')->value();
    }
}
