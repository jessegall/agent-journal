<?php

declare(strict_types=1);

namespace App\Access;

use App\Access\Contracts\ReadAdmission;
use App\Access\Contracts\ReadGrant as ReadGrantContract;
use App\Access\Dtos\AccessDecision;
use App\Access\Exceptions\ReadGrantRefused;
use App\Actors\Contracts\AgentTextRenderer;
use App\Shell\Dtos\AllowedNameList;
use App\Support\Reads\Data\ReadRequest;

final readonly class ReadGrant implements ReadGrantContract
{
    public function __construct(private ReadAdmission $admission, private AgentTextRenderer $texts) {}

    public function allows(ReadRequest $request): bool
    {
        return $this->admission->assess($request)->isAllowed;
    }

    public function assertAllowed(ReadRequest $request): void
    {
        $decision = $this->admission->assess($request);

        if (! $this->isAllowed($decision)) {
            throw ReadGrantRefused::because($this->texts->render($decision->reason));
        }
    }

    public function allowedTargets(string $name): AllowedNameList
    {
        return $this->admission->allowedTargets($name);
    }

    private function isAllowed(AccessDecision $decision): bool
    {
        return (bool) ($decision->isAllowed);
    }
}
