<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Automation\Contracts\AutomationHomePage;
use Domain\Automation\Data\AutomationHistoryData;
use Domain\Automation\Events\AutomationEvent;
use Domain\Automation\Http\Layouts\AutomationsPageLayout;
use Domain\Automation\Http\Requests\AutomationShowRequest;
use Domain\Automation\Http\Support\AutomationHistoryReader;
use Domain\Automation\Models\Automation;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * An automation beside the journal's list, with its controls and history.
 */
#[TypeScript]
#[PageRequest(AutomationShowRequest::class)]
#[Policy(Automation::class, Authorize::Read)]
#[Route('/automations/{automation}', 'automations.show')]
final class AutomationShowPage extends AutomationsPageLayout
{
    #[Hidden, FromContainer(AutomationShowRequest::class)]
    public AutomationShowRequest $request;

    #[Hidden, FromContainer(AutomationHistoryReader::class)]
    public AutomationHistoryReader $history;

    /**
     * The automation as its reader shows it, read again as it changes.
     *
     * @var LiveProp|array<string, mixed>
     */
    #[Computed]
    public LiveProp|array $automationReader {
        get => DataResolver::liveReadInRecord(
            $this->readerData(...),
            [AutomationEvent::class],
            $this->shownAutomation(),
        );
    }

    /**
     * What stands around the automation in its reader and stays the same as it changes.
     *
     * @var ClosureLazy|array<string, mixed>
     */
    #[Computed]
    public ClosureLazy|array $automationHome {
        get => DataResolver::lazyReadOf($this->homeData(...));
    }

    /**
     * The runs of the automation, and the action that runs it now.
     */
    #[Computed]
    public LiveProp|AutomationHistoryData $automationHistory {
        get => DataResolver::liveReadInRecord(
            fn (): AutomationHistoryData => $this->history->historyOf($this->request->record()),
            [AutomationEvent::class],
            $this->shownAutomation(),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function selectedRecordKey(): Option
    {
        return new Some($this->request->recordId());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function slotComponent(): Option
    {
        return new Some($this->homePage()->readerComponent());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function stepsAbove(): array
    {
        return [BreadcrumbData::to($this->title(), $this->listHref())];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function showsTopBar(): bool
    {
        return false;
    }

    /**
     * The data for the reader of the automation's home.
     *
     * @return array<string, mixed>
     */
    private function readerData(): array
    {
        $record = $this->request->record();

        return $this->homePage()->readerData($record->homeReference(), $record->asResource())->toArray();
    }

    /**
     * What the automation's home gives around it.
     *
     * @return array<string, mixed>
     */
    private function homeData(): array
    {
        $record = $this->request->record();

        return $this->homePage()->homeData($record->homeReference(), $record->asResource())->toArray();
    }

    /**
     * The page provided by the domain of this automation's home.
     */
    private function homePage(): AutomationHomePage
    {
        $record = $this->request->record();
        $home = $record->homeReference();

        return $this->places->forType($home->type)->getOrThrow(new NotFoundHttpException());
    }

    /**
     * The automation the address names, whose changes alone are followed.
     */
    private function shownAutomation(): RecordReference
    {
        return RecordReference::to(Automation::class, $this->request->recordId());
    }
}
