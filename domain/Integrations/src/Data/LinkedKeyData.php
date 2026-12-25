<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A part of a sign-in that stands in a saved key of a user, which is read anew for every request.
 */
final class LinkedKeyData extends JournalData
{
    /**
     * @param  string  $credential  the name of the credential it fills in
     * @param  string  $token  what stands for the key
     * @param  string  $ownerId  whose key it is
     * @param  string  $before  what comes before the key in the part, such as a user name with its colon
     */
    public function __construct(
        public readonly string $credential,
        public readonly string $token,
        #[Ulid]
        public readonly string $ownerId,
        public readonly string $before = '',
    ) {}
}
