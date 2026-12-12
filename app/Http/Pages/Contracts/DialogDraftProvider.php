<?php

declare(strict_types=1);

namespace App\Http\Pages\Contracts;

/**
 * A domain that lets an agent draft the creation dialogs from a sentence.
 */
interface DialogDraftProvider
{
    /**
     * The class that reads the drafts.
     *
     * @return class-string<DialogDraftReader>
     */
    public function dialogDraftReader(): string;
}
