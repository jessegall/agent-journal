<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Resolvers\Sharing;

use App\Deprecated\Http\Requests\Sharing\ReadShareRequest;
use App\Deprecated\Http\Sharing\ShareReadLimiter;
use App\Deprecated\Sharing\Exceptions\ShareLinkRefused;
use App\Deprecated\Sharing\Support\ReadPermit;
use App\Deprecated\Sharing\Support\ReadPermitIssuer;
use App\Deprecated\Sharing\Support\SourceAddressRule;
use App\Deprecated\Support\Resolver\AbstractResolver;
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
