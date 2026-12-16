<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Engine\Updates\UpdateFolder;
use App\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * The Update now of the Updates section in the settings.
 */
final readonly class RequestUpdateController
{
    public function __construct(
        private UpdateFolder $folder,
        private PageActionResponder $responder,
    ) {}

    /**
     * Requests an update from the host updater and goes back to the page.
     */
    public function __invoke(): RedirectResponse
    {
        $this->folder->requestUpdate();

        return $this->responder->backWithNotice(__('core.controllers.settings.request_update'));
    }
}
