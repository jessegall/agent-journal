<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Options\Option;
use App\Engine\Updates\Contracts\UpdateFolder;
use Domain\Terminals\Data\ClientCommitData;
use Domain\Terminals\Files\TerminalBundle;
use Domain\Terminals\Http\Requests\TerminalClientRequest;
use Domain\Terminals\Support\TerminalUpdateOffer;

/**
 * Answers the commit the journal runs and the digest of its files, so the journal command can renew its own when they are
 * older.
 */
final readonly class ShowClientCommitController
{
    public function __construct(
        private UpdateFolder $updates,
        private TerminalBundle $bundle,
        private TerminalUpdateOffer $offers,
    ) {}

    /**
     * The installed commit, none while the journal does not know it, and the digest while terminals may use it.
     */
    public function __invoke(TerminalClientRequest $request): ClientCommitData
    {
        return ClientCommitData::from([
            'commit' => $this->updates->status()->installed,
            'digest' => Option::when($this->offers->isOn(), $this->bundle->digest()),
        ]);
    }
}
