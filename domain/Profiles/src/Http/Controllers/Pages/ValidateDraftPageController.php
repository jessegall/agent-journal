<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers\Pages;

use App\Deprecated\Http\Responses\PageActionResponder;
use Domain\Profiles\Dtos\ValidateProfileScriptPayload;
use Domain\Profiles\Resolvers\WorkingDraftResolver;
use Domain\Profiles\Support\ProfileDraftValidator;
use Illuminate\Http\RedirectResponse;

/**
 * The script editor's check of its unsaved text, saving nothing: the page is shown again with what checking found as a
 * one-time flash, so the text never enters the page's props or history.
 *
 * @deprecated
 */
final readonly class ValidateDraftPageController
{
    /**
     * The flash key the editor reads the checked draft from.
     */
    public const string CHECKED_DRAFT = 'checkedDraft';

    public function __invoke(
        ValidateProfileScriptPayload $call,
        ProfileDraftValidator $drafts,
        PageActionResponder $responses,
    ): RedirectResponse {
        $revision = WorkingDraftResolver::of($call->profile)->resolve()->revision;

        $checked = $drafts->checked($call->profile, $revision, $call->scriptSource());

        return $responses->backWith(self::CHECKED_DRAFT, $checked);
    }
}
