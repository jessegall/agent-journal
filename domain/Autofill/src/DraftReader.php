<?php

declare(strict_types=1);

namespace Domain\Autofill;

use App\Engine\Actors\Contracts\Actor;
use App\Http\Data\DialogDraftData;
use App\Http\Pages\Contracts\DialogDraftReader;
use Domain\Autofill\Models\Draft;
use Override;
use PhpOption\Option;

/**
 * Reads the actor's newest draft of a creation dialog for the core list pages.
 */
final readonly class DraftReader implements DialogDraftReader
{
    #[Override]
    public function newestOf(Actor $actor): Option
    {
        $draft = Draft::query()->ownedBy($actor->getKey())->newestFirst()->option();

        return $draft->map(self::dialogDraftOf(...));
    }

    /**
     * The draft as the creation dialog reads it.
     */
    private static function dialogDraftOf(Draft $draft): DialogDraftData
    {
        return $draft->asDialogDraft();
    }
}
