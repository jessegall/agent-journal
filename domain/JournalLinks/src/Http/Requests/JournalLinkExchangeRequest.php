<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Requests;

use Domain\JournalLinks\Data\Contract\ExchangeData;
use Illuminate\Container\Attributes\Scoped;

/**
 * What the other journal of a link sends and requests, again and again.
 */
#[Scoped]
final class JournalLinkExchangeRequest extends ContractRequest
{
    /**
     * What the other journal gave.
     */
    public function question(): ExchangeData
    {
        return ExchangeData::validateAndCreate($this->values());
    }
}
