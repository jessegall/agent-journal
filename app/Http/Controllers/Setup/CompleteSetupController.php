<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setup;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Setups\Commands\RecordSetupProgress\RecordSetupProgressCommand;
use App\Engine\Setups\Data\RecordSetupProgressData;
use App\Engine\Setups\Enums\SetupRunChange;
use App\Engine\Setups\SetupRegistry;
use App\Http\Requests\Setup\CompleteSetupRequest;
use App\Http\Responses\Contracts\PageActionResponder;
use App\Http\Support\ExtensionSetupReader;
use Illuminate\Http\RedirectResponse;

/**
 * Completes the setup of an extension after its last step, and goes to the page of the extension.
 */
final readonly class CompleteSetupController
{
    public function __construct(
        private CommandBus $commands,
        private SetupRegistry $setups,
        private ExtensionSetupReader $pages,
        private PageActionResponder $responder,
    ) {}

    /**
     * Records the setup completed; not found for a setup no extension adds.
     */
    public function __invoke(CompleteSetupRequest $request): RedirectResponse
    {
        $key = $request->setupKey();
        $setup = $this->setups->find($key)->getOrCall(static fn (): never => abort(404));
        $address = $this->pages->pageAfter($key)->getOrCall(static fn (): never => abort(404));
        $data = RecordSetupProgressData::new(SetupRunChange::Complete, $setup->stageCount());

        $this->commands->dispatch(new RecordSetupProgressCommand($setup->key, $data));

        return $this->responder->redirectWithNotice(
            $address,
            __('core.pages.setups.extension.ready', ['name' => $setup->title]),
        );
    }
}
