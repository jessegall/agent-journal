<?php

declare(strict_types=1);

namespace Domain\Toolkits;

use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Toolkits\Models\ToolkitBuild;
use Domain\Toolkits\Models\ToolkitChoice;
use Domain\Toolkits\Models\ToolkitEntry;

/**
 * The reads and writes of the Toolkits domain.
 */
final readonly class ToolkitsApi implements DomainApi
{
    /**
     * The catalogue entry, while it is not archived.
     *
     * @param  string  $id
     * @return Option<ToolkitEntry>
     */
    public function find(string $id): Option
    {
        return ToolkitEntry::query()->available()->whereKey($id)->option();
    }

    /**
     * The saved choice an image was built from, found by the digest of its attempt's proof, also once the profile's
     * selection is retired.
     *
     * @param  string  $proofDigest
     * @return Option<ToolkitChoice>
     */
    public function choiceOfProof(string $proofDigest): Option
    {
        foreach (ToolkitBuild::query()->withProof($proofDigest)->with('selection')->option() as $build) {
            return $build->selection->firstChoicesNumbered($build->choice_version);
        }

        return None::create();
    }
}
