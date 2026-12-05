<?php

namespace Tests\Fixtures\OptionalInputReads\Http\Requests;

final class NoteRequest extends \Illuminate\Foundation\Http\FormRequest
{
    public function after(): string|null
    {
        if (! $this->filled('after')) {
            return null;
        }

        return $this->string('after')->toString();
    }

    public function search(): string|null
    {
        $words = trim($this->string('search')->toString());

        if ($words === '') {
            return null;
        }

        return $words;
    }

    public function firstLine(): int
    {
        if (! $this->filled('first_line')) {
            return 1;
        }

        return $this->integer('first_line');
    }

    public function title(string $fallback): string|null
    {
        if ($fallback === '') {
            return null;
        }

        return $fallback;
    }
}
