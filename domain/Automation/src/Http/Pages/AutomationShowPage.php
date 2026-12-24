<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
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
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * An automation beside the journal's list, with its controls and history.
 */
#[TypeScript]
#[Policy(Automation::class, Authorize::Read)]
#[Route('/automations/{automation}', 'automations.show')]
#[PageRequest(AutomationShowRequest::class)]
final class AutomationShowPage extends AutomationsPageLayout
{
    #[Hidden, FromContainer(AutomationShowRequest::class)]
    public AutomationShowRequest $request;

    #[Hidden, FromContainer(AutomationHistoryReader::class)]
    public AutomationHistoryReader $history;

    /**
     * The selected place's reader props.
     *
     * @var LiveProp|array<string, mixed>
     */
    #[Computed]
    public LiveProp|array $automationReader {
        get => DataResolver::liveReadOf($this->readerData(...), [AutomationEvent::class]);
    }

    /**
     * The runs of the automation, and the action that runs it now.
     */
    #[Computed]
    public LiveProp|AutomationHistoryData $automationHistory {
        get => DataResolver::liveReadOf(
            fn (): AutomationHistoryData => $this->history->historyOf($this->request->record()),
            [AutomationEvent::class],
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
        $data = $this->homePage()->readerData($record->homeReference(), $record->asResource());

        return $data->toArray();
    }

    /**
     * The page provided by the domain of this automation's home.
     */
    private function homePage(): AutomationHomePage
    {
        $home = $this->request->record()->homeReference();

        $page = $this->places->forType($home->type);

        return $page->getOrThrow(new NotFoundHttpException());
    }
}
