<?php

declare(strict_types=1);

namespace App\Profiles\Commands\StopScriptEditorBinding;

use App\Bus\Contracts\CommandHandler;
use App\Profiles\Models\ScriptEditorBinding;
use App\Resolvers\Profiles\ScriptEditorBindingResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;

/**
 * Makes the one change of the script editor binding its command names.
 */
final readonly class StopScriptEditorBindingHandler implements CommandHandler
{
    /**
     * @param  ScriptEditorBindingResolver<ScriptEditorBinding>  $binding
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('scriptEditorBindingId'), Lock]
        private ScriptEditorBindingResolver $binding,

    ) {}

    public function handle(StopScriptEditorBindingCommand $command): void
    {
        $scriptEditorBinding = $this->binding->resolve();
        $scriptEditorBinding->stop(CarbonImmutable::now());
    }
}
