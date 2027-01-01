<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Options\Some;
use App\Engine\Storage\Contracts\StorageSource;
use App\Engine\Storage\Dto\StorageShare;
use App\Engine\Storage\Enums\StorageKind;
use Carbon\CarbonImmutable;
use Domain\Core\Agents\Models\Agent;
use Override;

/**
 * The copies of projects agents work in, as each was measured last.
 */
final readonly class AgentCopyStorage implements StorageSource
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function storageShares(): array
    {
        $bytes = (int) Agent::query()->withCopy()->sum('copy_bytes');
        $href = new Some(route('agents.copies', absolute: false));

        return [new StorageShare(StorageKind::AgentCopies, $bytes, CarbonImmutable::now(), $href)];
    }
}
