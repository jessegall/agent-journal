<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Toolkits\Contracts\Toolkits;
use Domain\Toolkits\Data\AddableToolkitsData;
use Override;

/**
 * Reads every toolkit to add one from a phone.
 *
 * @implements PageResolver<AddableToolkitsData>
 */
final readonly class AddableToolkitsResolver implements PageResolver
{
    public function __construct(private Toolkits $toolkits) {}

    /**
     * The toolkits by name.
     */
    #[Override]
    public function resolve(): AddableToolkitsData
    {
        return $this->toolkits->addableToolkits();
    }
}
