<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;

/**
 * The provider and reason for a failed image build.
 */
final class ImageBuildFailureData extends JournalData
{
    public function __construct(public readonly string $provider, public readonly string $reason) {}
}
