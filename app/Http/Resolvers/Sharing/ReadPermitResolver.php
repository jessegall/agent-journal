<?php

declare(strict_types=1);

namespace App\Http\Resolvers\Sharing;

use App\Http\Requests\Sharing\ReadShareRequest;
use App\Http\Sharing\ShareReadLimiter;
use App\Sharing\Exceptions\ShareLinkRefused;
use App\Sharing\Support\ReadPermit;
use App\Sharing\Support\ReadPermitIssuer;
use App\Sharing\Support\SourceAddressRule;
use App\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * The permit the request's share token grants; a token that leads nowhere is counted against the invalid-link limits
 * first.
 *
 * @extends AbstractResolver<ReadPermit>
 */
#[Scoped]
final class ReadPermitResolver extends AbstractResolver
{
    public function __construct(
        private readonly ReadShareRequest $request,
        private readonly ReadPermitIssuer $permits,
        private readonly ShareReadLimiter $limits,
    ) {}

    protected function resolveValue(): ReadPermit
    {
        try {
            return $this->permits->issue($this->request->token());
        } catch (ShareLinkRefused $refused) {
            $this->limits->countInvalid(SourceAddressRule::none()->sourceOf($this->request));

            throw $refused;
        }
    }
}
