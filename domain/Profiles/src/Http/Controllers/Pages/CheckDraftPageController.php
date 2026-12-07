<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers\Pages;

use App\Http\Responses\PageActionResponder;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Profiles\Dtos\CheckProfileScriptPayload;
use Domain\Profiles\Processes\Readers\ProfileDraftReader;
use Domain\Profiles\Resolvers\ProfileDraftResolver;
use Illuminate\Http\RedirectResponse;

/**
 * The script editor's check of its unsaved text, saving nothing: the page is shown again with what checking found as a
 * one-time flash, so the text never enters the page's props or history.
 */
final readonly class CheckDraftPageController
{
    /**
     * The flash key the editor reads the checked draft from.
     */
    public const string CHECKED_DRAFT = 'checkedDraft';

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProfileDraftResolver $draft,

    ) {}

    public function __invoke(
        CheckProfileScriptPayload $call,
        ProfileDraftReader $drafts,
        PageActionResponder $responses,
    ): RedirectResponse {
        $revision = $this->draft->forProfileOrNew($call->profile)->resolve()->revision;

        $checked = $drafts->checked($call->profile, $revision, $call->scriptSource());

        return $responses->backWith(self::CHECKED_DRAFT, $checked);
    }
}
