<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setup;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Setups\Commands\RecordSetupProgress\RecordSetupProgressCommand;
use App\Engine\Setups\Dto\Setup;
use App\Engine\Setups\Enums\SetupRunChange;
use App\Engine\Setups\SetupRegistry;
use App\Http\Requests\RecordSetupProgressRequest;
use App\Http\Responses\Contracts\PageActionResponder;
use App\Http\Support\ExtensionSetupReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Skips, completes or restarts the signed-in actor's run through a setup.
 */
final readonly class RecordSetupProgressController
{
    public function __construct(
        private CommandBus $commands,
        private SetupRegistry $setups,
        private Redirector $redirect,
        private ExtensionSetupReader $pages,
        private PageActionResponder $responder,
    ) {}

    /**
     * Records the change and goes on: to the setup's first stage after a restart, else to the page of its extension, or
     * home for a setup of the journal.
     */
    public function __invoke(RecordSetupProgressRequest $request): RedirectResponse
    {
        $setup = $this->setupOf($request->setupKey());
        $data = $request->change();

        $this->commands->dispatch(new RecordSetupProgressCommand($setup->key, $data));

        if ($data->change->is(SetupRunChange::Restart)) {
            return $this->redirect->to($setup->hrefOf(1));
        }

        foreach ($this->pages->pageAfter($setup->key) as $address) {
            return $this->responder->redirectWithNotice($address, self::noticeOf($setup, $data->change));
        }

        return $this->redirect->to(route('home'));
    }

    /**
     * The setup of the key; not found for a setup the journal does not offer.
     */
    private function setupOf(string $key): Setup
    {
        return $this->setups->find($key)->getOrCall(static fn (): never => abort(404));
    }

    /**
     * What to say once an extension's setup is left for later or done.
     */
    private static function noticeOf(Setup $setup, SetupRunChange $change): string
    {
        if ($change->is(SetupRunChange::Skip)) {
            return __('core.pages.setups.extension.later_notice');
        }

        return __('core.pages.setups.extension.ready', ['name' => $setup->title]);
    }
}
