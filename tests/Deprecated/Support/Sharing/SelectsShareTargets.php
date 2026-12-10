<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Sharing;

use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use App\Deprecated\Sharing\Support\Share\ConsumedPreview;
use App\Deprecated\Sharing\Support\Share\Data\ShareSelectedTarget;
use App\Deprecated\Sharing\Support\Share\ShareCandidateReader;
use App\Deprecated\Sharing\Support\Share\ShareLinkedCandidate;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\ShareRecordCard;

/**
 * A preview consumed with one target selected, reached from the source by the target's link, for the tests that make
 * a share's members without the whole preview flow.
 */
trait SelectsShareTargets
{
    private function selected(
        ShareGatewayConfiguration $configuration,
        RecordIdentity $source,
        ShareSelectedTarget $target,
    ): ConsumedPreview {
        $candidate = new ShareLinkedCandidate(
            new ShareRecordCard($target->record, 'Target', $target->publicationVersion),
            $source,
            $target->linkId,
        );

        $root = new ShareRecordCard($source, 'Source', '1');

        return new ConsumedPreview($configuration, $source, [$target], new ShareCandidateReader($root, [$candidate]));
    }
}
