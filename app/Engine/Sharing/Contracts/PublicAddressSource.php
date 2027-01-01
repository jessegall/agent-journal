<?php

declare(strict_types=1);

namespace App\Engine\Sharing\Contracts;

use App\Engine\Options\Option;
use App\Engine\Sharing\Dto\LinkAddress;

/**
 * The public address of the journal, which a domain that knows one gives.
 */
interface PublicAddressSource
{
    /**
     * The address links can be opened at now, whoever asks; none while there is none.
     *
     * @return Option<LinkAddress>
     */
    public function standing(): Option;

    /**
     * Every host the journal can be or could be reached at, open now or not.
     *
     * @return list<string>
     */
    public function hosts(): array;
}
