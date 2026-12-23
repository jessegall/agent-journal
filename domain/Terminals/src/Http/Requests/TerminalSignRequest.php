<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Requests;

use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Scoped;

/**
 * A sign of a terminal that its driver runs, with the digest of the files it works with.
 */
#[Scoped]
final class TerminalSignRequest extends TerminalRequest
{
    /**
     * The header a terminal sends the digest in.
     */
    public const string DIGEST_HEADER = 'Journal-Client-Digest';

    /**
     * The digest of the files the terminal works with; none from one that no release installed.
     *
     * @return Option<string>
     */
    public function clientDigest(): Option
    {
        return Option::fromValue($this->header(self::DIGEST_HEADER));
    }
}
