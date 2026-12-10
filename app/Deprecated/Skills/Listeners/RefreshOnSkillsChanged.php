<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Listeners;

use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Deprecated\Skills\Events\SkillsChanged;
use App\Deprecated\Skills\Jobs\PublishSkillCatalogue;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Wakes catalogue publication after an edit commits.
 *
 * @deprecated
 */
final readonly class RefreshOnSkillsChanged implements Listener
{
    public function __construct(
        private Dispatcher $jobs,
    ) {}

    public function handle(SkillsChanged $event): void
    {
        $this->jobs->dispatch(new PublishSkillCatalogue());
    }
}
