<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use Illuminate\Container\Attributes\Scoped;

/**
 * Approving a reviewed change, which its draft holds whole.
 */
#[Scoped]
final class ApproveChangeRequest extends IntegrationRequest
{
    /**
     * The id of the draft the address names.
     */
    public function draftId(): string
    {
        return (string) $this->route('draft');
    }
}
