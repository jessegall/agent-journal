<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers\CredentialService;

use App\Deprecated\Support\Resolver\AbstractResolver;
use Domain\Integrations\Data\HeldCredentialData;
use Domain\Integrations\Http\Requests\CredentialServiceRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * The held credential a credential service operation reads: its sealed reference and its owner, from the request.
 *
 * @extends AbstractResolver<HeldCredentialData>
 */
#[Scoped]
final class HeldCredentialResolver extends AbstractResolver
{
    public function __construct(private readonly CredentialServiceRequest $request) {}

    protected function resolveValue(): HeldCredentialData
    {
        return new HeldCredentialData($this->request->reference(), $this->request->owner()->text());
    }
}
