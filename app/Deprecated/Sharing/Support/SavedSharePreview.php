<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support;

use App\Deprecated\Sharing\Support\Share\ShareCandidateReader;

/**
 * A saved preview the owner confirms a share with: its id and digest, and the candidates it was chosen from.
 *
 * @deprecated
 */
final readonly class SavedSharePreview
{
    public function __construct(
        public string $previewId,
        public string $digest,
        public ShareCandidateReader $candidates,
    ) {}
}
