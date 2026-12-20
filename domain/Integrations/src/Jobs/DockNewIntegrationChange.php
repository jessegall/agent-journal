<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Concerns\DocksNewRecord;
use Domain\Integrations\Models\IntegrationChange;
use Override;

/**
 * Docks a prepared change in the chat of its agent, where its owner decides.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockNewIntegrationChange implements Job
{
    use DocksNewRecord;

    public function __construct(public string $changeId) {}

    /**
     * The prepared change.
     */
    #[Override]
    protected function record(): RecordReference
    {
        return RecordReference::to(IntegrationChange::class, $this->changeId);
    }
}
