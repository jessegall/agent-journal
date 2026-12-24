<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * Reading the address of a proposed service, which its draft holds.
 */
#[Scoped]
final class ReadProposedServiceRequest extends IntegrationRequest
{
    /**
     * The id of the draft the address names.
     */
    public function draftId(): string
    {
        return (string) $this->route('draft');
    }
}
