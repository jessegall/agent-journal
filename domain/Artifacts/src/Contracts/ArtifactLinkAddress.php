<?php

declare(strict_types=1);

namespace Domain\Artifacts\Contracts;

use App\Engine\Options\Option;
use Domain\Artifacts\Dto\LinkAddress;
use Domain\Artifacts\Http\Data\ArtifactShareData;

/**
 * The public address a link to an artifact would be made with, and what can be done while there is none.
 */
interface ArtifactLinkAddress
{
    /**
     * The address as it is now, with the services that could give one.
     */
    public function read(): ArtifactShareData;

    /**
     * The address links can be opened at now, whoever asks; none while there is none.
     *
     * @return Option<LinkAddress>
     */
    public function standing(): Option;
}
