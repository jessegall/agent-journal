<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Pages\Setups;

use App\Engine\Setups\SetupRegistry;
use App\Http\Layouts\Setups\SetupStepPageLayout;
use App\Http\Pages\Setups\Data\SetupActionData;
use Override;
use PhpOption\Option;
use PhpOption\Some;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The setup's last step: the journal is ready, and more projects can be added from Projects.
 */
#[TypeScript]
final class ReadySetupPage extends SetupStepPageLayout
{
    /**
     * Where Finish setup posts the welcome setup's completion.
     */
    #[Computed]
    public string $nextHref {
        get => route('setups.update', SetupRegistry::WELCOME);
    }

    /**
     * The step under the domain's setup pages.
     */
    #[Override]
    public function component(): string
    {
        return 'setups/Ready';
    }

    #[Override]
    protected function title(): string
    {
        return "You're ready";
    }

    #[Override]
    protected function line(): string
    {
        return 'You can add more projects anytime from Projects.';
    }

    #[Override]
    protected function primary(): Option
    {
        return new Some(SetupActionData::from(['label' => 'Finish setup']));
    }

    #[Override]
    protected function isCentred(): bool
    {
        return true;
    }
}
