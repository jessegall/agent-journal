<?php

declare(strict_types=1);

namespace App\Access;

use App\Messages\Contracts\AdmittedAudience as AdmittedRecipientsContract;

/**
 * The admitted audience: the configured owner, or nobody when none is configured.
 *
 * @deprecated
 */
final readonly class AdmittedAudience implements AdmittedRecipientsContract
{
    public function __construct(private AccessConfiguration $settings) {}

    public function userIds(): array
    {
        if ($this->settings->ownerId === null) {
            return [];
        }

        return [$this->settings->ownerId];
    }
}
