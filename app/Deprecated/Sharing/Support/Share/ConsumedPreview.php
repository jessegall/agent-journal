<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support\Share;

use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use App\Deprecated\Sharing\Support\Share\Data\ShareSelectedTarget;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Sharing\Support\Share\ShareCandidateReader;

/**
 * A preview the owner confirmed and used, under its locked gateway configuration: the root, the selected targets and
 * the candidates they were found among, from which each target's source is read.
 *
 * @deprecated
 */
final readonly class ConsumedPreview
{
    /**
     * @param  list<ShareSelectedTarget>  $selection
     */
    public function __construct(
        public ShareGatewayConfiguration $configuration,
        public RecordIdentity $root,
        public array $selection,
        public ShareCandidateReader $candidates,
    ) {}
}
