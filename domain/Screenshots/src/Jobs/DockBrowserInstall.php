<?php

declare(strict_types=1);

namespace Domain\Screenshots\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Concerns\DocksNewRecord;
use Domain\Screenshots\Models\BrowserInstall;
use Override;

/**
 * Docks the card of the browser in the chat that asked for it.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class DockBrowserInstall implements Job
{
    use DocksNewRecord;

    public function __construct(public string $installId) {}

    /**
     * The installation asked for.
     */
    #[Override]
    protected function record(): RecordReference
    {
        return RecordReference::to(BrowserInstall::class, $this->installId);
    }
}
