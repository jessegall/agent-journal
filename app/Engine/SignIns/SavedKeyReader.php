<?php

declare(strict_types=1);

namespace App\Engine\SignIns;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\SignIns\Contracts\SavedKeySource;
use App\Engine\SignIns\Data\SavedKeyLinkData;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds the keys a user saved, wherever the journal keeps them.
 */
#[Scoped]
final readonly class SavedKeyReader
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
            ->map(static fn (SavedKeySource $source): PageComponentData => $source->picker());
    }

    /**
     * The name and the page of the owner's key; none when it is gone.
     *
     * @param  string  $token
     * @param  string  $ownerId
     * @return Option<SavedKeyLinkData>
     */
    public function linkTo(string $token, string $ownerId): Option
    {
        foreach ($this->sources() as $source) {
            $link = $source->linkTo($token, $ownerId);

            if ($link->isDefined()) {
                return $link;
            }
        }

        return new None();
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
     * @return list<SavedKeySource>
     */
    private function sources(): array
    {
        return $this->journal->extensions()->implementing(SavedKeySource::class)->make();
    }
}
