<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Requests;

use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The request for the frame of one file of a copy under review, and what the browser says about it.
 */
#[Scoped]
final class ShowReleaseScreenRequest extends FormRequest
{
    /**
     * A request for a frame has no input of its own to check.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The id of the release in the address.
     */
    public function releaseId(): string
    {
        return (string) $this->route('release');
    }

    /**
     * @return int
     */
    public function position(): int
    {
        return (int) $this->route('position');
    }

    /**
     * Whether a frame of a page of the journal itself asks.
     */
    public function isFramedByJournal(): bool
    {
        return $this->header('Sec-Fetch-Dest') === 'iframe' && $this->header('Sec-Fetch-Site') === 'same-origin';
    }
}
