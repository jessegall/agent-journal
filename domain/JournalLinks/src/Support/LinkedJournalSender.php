<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Http\Contracts\SenderSource;
use Domain\JournalLinks\Models\JournalLink;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Override;

/**
 * Knows another journal by the key of the link its files come through.
 */
final readonly class LinkedJournalSender implements SenderSource
{
    /**
     * What the address of a link begins with, before its id.
     */
    private const string LINKS = '/journal-links/';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function knows(Request $request, string $address): bool
    {
        if (! str_starts_with($address, self::LINKS)) {
            return false;
        }

        $linkId = Str::before(Str::after($address, self::LINKS), '/');
        $key = (string) $request->bearerToken();

        return JournalLink::findById($linkId)
            ->filter(static fn (JournalLink $link): bool => $link->isOpenedBy($key))
            ->isDefined();
    }
}
