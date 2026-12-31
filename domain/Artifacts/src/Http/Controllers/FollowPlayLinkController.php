<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Options\Option;
use App\Http\Responses\PageActionResponder;
use Domain\Artifacts\Http\Data\PlayData;
use Domain\Artifacts\Http\Data\PlayFollowData;
use Domain\Artifacts\Http\Requests\FollowPlayLinkRequest;
use Domain\Artifacts\Http\Resolvers\PlayReader;
use Domain\Artifacts\Models\Artifact;
use Illuminate\Http\RedirectResponse;

/**
 * Answers a link of a playing design to another artifact with where that one is played; nothing for a person who may not
 * see it.
 */
#[Policy(Artifact::class, Authorize::Use)]
#[Policy(Artifact::class, Authorize::Read)]
final readonly class FollowPlayLinkController
{
    public const string ANSWER = 'follow';

    public function __construct(private PageActionResponder $responder, private PlayReader $play) {}

    public function __invoke(FollowPlayLinkRequest $request): RedirectResponse
    {
        $target = Option::fromValue(Artifact::query()->find($request->string('target')->value()));
        $play = $target->flatMap($this->play->linkedTo(...));
        $version = $play->isDefined() ? $target->get()->version : 0;

        return $this->responder->backWithValue(self::ANSWER, new PlayFollowData($play, $version)->toArray());
    }
}
