<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Storage\Contracts\StorageSource;
use App\Engine\Storage\Dto\StorageShare;
use App\Engine\Storage\Enums\StorageKind;
use Carbon\CarbonImmutable;
use Override;

/**
 * The folders of chats and their temporary files on the machines of the users, as their terminals report them.
 */
final readonly class ChatFolderStorage implements StorageSource
{
    public function __construct(private MachineSizeCache $sizes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function storageShares(): array
    {
        $chats = $this->sizes->allOf(HealthMeasure::ChatFolders);
        $temporary = $this->sizes->allOf(HealthMeasure::TemporaryFiles);

        if ($chats === [] && $temporary === []) {
            return [];
        }

        $bytes = array_sum($chats) + array_sum($temporary);
        $measuredAt = $this->sizes->newestReportAt(HealthMeasure::ChatFolders, HealthMeasure::TemporaryFiles);

        return [new StorageShare(StorageKind::Chats, $bytes, $measuredAt)];
    }
}
