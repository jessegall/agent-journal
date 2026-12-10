<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support;

use App\Deprecated\Resolvers\Sharing\TokenShareResolver;
use App\Deprecated\Sharing\Exceptions\ReadPermitMissing;
use App\Deprecated\Sharing\Exceptions\ShareLinkRefused;
use App\Deprecated\Sharing\Support\Share\ShareToken;
use App\Deprecated\Support\Registry;
use Illuminate\Container\Attributes\Scoped;
use App\Deprecated\Sharing\Support\ReadPermit;

/**
 * The read permits of one request: the share bridge issues one from a token, the read command takes it once by its
 * reference, and the share bridge clears the rest when the request ends. A token never leaves this class.
 *
 * @deprecated
 */
#[Scoped]
final class ReadPermitIssuer
{
    private const int REFERENCE_BYTES = 16;

    /**
     * @var Registry<ReadPermit>
     */
    private readonly Registry $permits;

    public function __construct()
    {
        $this->permits = Registry::replacing(ReadPermitMissing::forReference(...));
    }

    /**
     * A permit for the share the token opens, even one no longer readable, so the read can record its denial; a
     * malformed token is refused before anything is read.
     *
     * @throws ShareLinkRefused
     */
    public function issue(string $token): ReadPermit
    {
        if (! ShareToken::hasShape($token)) {
            throw ShareLinkRefused::malformed();
        }

        $digest = ShareToken::digestOf($token);
        $unknown = ShareLinkRefused::unknown();
        $share = TokenShareResolver::of($digest)->resolve()->getOrThrow($unknown);
        $permit = new ReadPermit($share->id, $share->scope_version, bin2hex(random_bytes(self::REFERENCE_BYTES)));
        $this->permits->put($permit->reference, $permit);

        return $permit;
    }

    /**
     * @throws ReadPermitMissing
     */
    public function take(string $reference): ReadPermit
    {
        $permit = $this->permits->get($reference);
        $this->permits->remove($reference);

        return $permit;
    }

    public function clear(): void
    {
        $this->permits->clear();
    }
}
