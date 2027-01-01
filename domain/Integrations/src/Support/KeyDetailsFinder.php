<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Domains\Contracts\Journal;
use Domain\Integrations\Contracts\KeyDetailsReader;
use Domain\Integrations\Dto\KeyDetails;
use Illuminate\Container\Attributes\Scoped;
use SensitiveParameter;

/**
 * Has the service of a key say what it knows of it.
 */
#[Scoped]
final readonly class KeyDetailsFinder
{
    public function __construct(private Journal $journal) {}

    /**
     * What the service with the short name says of the key; empty for a service that says nothing of its keys.
     */
    public function detailsOf(string $provider, string $server, #[SensitiveParameter] string $key): KeyDetails
    {
        $readers = $this->journal->extensions()->implementing(KeyDetailsReader::class)->make();

        foreach ($readers as $reader) {
            if ($reader->key() === $provider) {
                return $reader->detailsOf($server, $key);
            }
        }

        return new KeyDetails();
    }
}
