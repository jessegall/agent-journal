<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Data\PageComponentData;
use Domain\JournalLinks\Contracts\TunnelKeySource;

/**
 * Finds the keys the user saved in the journal, for a tunnel to be opened with.
 */
final readonly class SavedTunnelKeyReader
{
    public function __construct(private Journal $journal) {}

    /**
     * What a user chooses a saved key with; none while nothing in the journal keeps them.
     *
     * @return Option<PageComponentData>
     */
    public function picker(): Option
    {
        return Option::fromValue(array_first($this->sources()))
            ->map(static fn (TunnelKeySource $source): PageComponentData => $source->picker());
    }

    /**
     * The owner's key the token stands for; none when it is gone.
     *
     * @param  string  $token
     * @param  string  $ownerId
     * @return Option<string>
     */
    public function valueOf(string $token, string $ownerId): Option
    {
        foreach ($this->sources() as $source) {
            $key = $source->valueOf($token, $ownerId);

            if ($key->isDefined()) {
                return $key;
            }
        }

        return new None();
    }

    /**
     * Everything that keeps keys.
     *
     * @return list<TunnelKeySource>
     */
    private function sources(): array
    {
        return $this->journal->extensions()->implementing(TunnelKeySource::class)->make();
    }
}
