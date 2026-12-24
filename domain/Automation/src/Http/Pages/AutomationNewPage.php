<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Pages;

use App\Engine\Options\Option;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Automation\Data\AutomationStartData;
use Domain\Automation\Http\Layouts\AutomationsPageLayout;
use Domain\Automation\Http\Requests\AutomationIndexRequest;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The start of a new automation, beside the list; on a phone in its place.
 */
#[TypeScript]
#[PageRequest(AutomationIndexRequest::class)]
#[Route('/automations/new', 'automations.new')]
final class AutomationNewPage extends AutomationsPageLayout
{
    #[Hidden, FromContainer(AutomationIndexRequest::class)]
    public AutomationIndexRequest $request;

    /**
     * What the automation can start from.
     */
    #[Computed]
    public ClosureLazy|AutomationStartData $start {
        get => Lazy::closure(fn (): AutomationStartData => $this->starts->read());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function slotComponent(): Option
    {
        return self::relativeComponent('components/start/StartLanding');
    }
}
