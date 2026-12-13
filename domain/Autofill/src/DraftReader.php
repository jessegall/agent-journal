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
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function find(Actor $actor, string $id): Option
    {
        return Draft::query()->ownedBy($actor->getKey())->whereKey($id)->option()->map(self::dialogDraftOf(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function address(): string
    {
        return route('drafts.store');
    }

    /**
     * The draft as the creation dialog reads it.
     */
    private static function dialogDraftOf(Draft $draft): DialogDraftData
    {
        return $draft->asDialogDraft();
    }
}
