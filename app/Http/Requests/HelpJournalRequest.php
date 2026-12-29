<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Help\HelpFronts;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Http\Exceptions\HttpResponseException;
use Override;

/**
 * The request of the help of the journal, which is the first page of the help while no extension fills that one.
 */
#[Scoped]
final class HelpJournalRequest extends HelpRequest
{
    /**
     * Leads to the first page when it is the journal's own.
     */
    #[Override]
    protected function passedValidation(): void
    {
        if (! $this->container->make(HelpFronts::class)->exist()) {
            throw new HttpResponseException(redirect()->route('help'));
        }
    }
}
