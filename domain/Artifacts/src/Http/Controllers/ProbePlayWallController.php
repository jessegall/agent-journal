<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Controllers;

use Domain\Artifacts\Http\Play\PlayAnswer;
use Domain\Artifacts\Http\Play\PlayHeaders;
use Domain\Artifacts\Http\Play\PlayPages;
use Domain\Artifacts\Http\Requests\ProbePlayWallRequest;
use Domain\Artifacts\Models\ArtifactPlayTicket;

/**
 * The fixed addresses the door's page tries the wall with: a frame with it, one without, and the address both call.
 */
final readonly class ProbePlayWallController
{
    public function __construct(private PlayPages $pages) {}

    public function __invoke(ProbePlayWallRequest $request): PlayAnswer
    {
        if ($request->isPing()) {
            return new PlayAnswer(PlayAnswer::HTTP_NO_CONTENT, PlayHeaders::refusal());
        }

        $journal = $request->frameDigest()->flatMap(ArtifactPlayTicket::journalOfFrame(...));

        foreach ($journal as $journalOrigin) {
            return $this->pages->probe($request->getSchemeAndHttpHost(), $request->isWalled(), $journalOrigin);
        }

        return PlayAnswer::refused();
    }
}
