<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers\Pages;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use Domain\Profiles\Commands\SaveProfileDraft\SaveProfileDraftCommand;
use Domain\Profiles\Dtos\SaveProfileDraftPayload;
use Domain\Profiles\Support\ProfileDraftValidator;
use Illuminate\Http\RedirectResponse;

/**
 * The script editor saves its draft at the revision it read; the page is shown again with the saved draft and what
 * checking finds as a one-time flash, and a refusal arrives as the page's errors.
 *
 * @deprecated
 */
final readonly class SaveDraftPageController
{
    /**
     * The flash key the editor reads the saved draft from.
     */
    public const string SAVED_DRAFT = 'savedDraft';

    #[DispatchesCommand(SaveProfileDraftCommand::class)]
    public function __invoke(
        SaveProfileDraftPayload $call,
        CommandBus $commands,
        ProfileDraftValidator $drafts,
        PageActionResponder $responses,
    ): RedirectResponse {
        $revision = $commands->run(new SaveProfileDraftCommand(
            $call->profile,
            expectedRevision: $call->expectedRevision,
            source: $call->scriptSource(),
        ))->get();

        $checked = $drafts->checked($call->profile, $revision, $call->scriptSource());

        return $responses->backWith(self::SAVED_DRAFT, $checked);
    }
}
