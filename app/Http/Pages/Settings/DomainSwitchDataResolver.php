<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Http\Data\DomainSwitchData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\DomainRequest;
use App\Http\Support\DomainSwitchReader;
use Override;

/**
 * The switch of the domain the address names.
 *
 * @implements PageResolver<DomainSwitchData>
 */
final readonly class DomainSwitchDataResolver implements PageResolver
{
    public function __construct(
        private DomainRequest $request,
        private DomainSwitchReader $switches,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): DomainSwitchData
    {
        return $this->switches->of($this->request->domain());
    }
}
