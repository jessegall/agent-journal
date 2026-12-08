<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\Http\Navigation\Contracts\ClientUpdate;
use Domain\Integrations\Enums\GithubImportStatus;

/**
 * Cloning a picked repository into a new project moved on: asked for, cloning, cloned or failed.
 */
final readonly class GithubImportChanged implements ClientUpdate, IntegrationEvent
{
    public function __construct(public string $importId, public GithubImportStatus $status) {}
}
