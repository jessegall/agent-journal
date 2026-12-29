<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The request for one still screen, and what the browser says about it.
 */
#[Scoped]
final class ShowStillScreenRequest extends FormRequest
{
    private const string DESTINATION = 'Sec-Fetch-Dest';

    private const string SITE = 'Sec-Fetch-Site';

    /**
     * A request for a screen has no input of its own to check.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The id of the screen the address names.
     */
    public function screenId(): string
    {
        return (string) $this->route('screen');
    }

    /**
     * Whether a frame asks.
     */
    public function isFramed(): bool
    {
        return $this->header(self::DESTINATION) === 'iframe';
    }

    /**
     * Whether somebody opens the address itself.
     */
    public function isVisit(): bool
    {
        return $this->header(self::DESTINATION) === 'document';
    }

    /**
     * Whether a page of the journal itself asks.
     */
    public function isFromJournal(): bool
    {
        return $this->header(self::SITE) === 'same-origin';
    }
}
