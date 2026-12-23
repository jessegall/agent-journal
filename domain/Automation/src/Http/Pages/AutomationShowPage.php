<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\Route;
use Domain\Automation\Contracts\AutomationPlacePage;
use Domain\Automation\Events\AutomationEvent;
use Domain\Automation\Http\Layouts\AutomationsPageLayout;
use Domain\Automation\Http\Requests\AutomationShowRequest;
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
#[Route('/automations/{automation}', 'automations.show')]
#[Policy(Automation::class, Authorize::Read)]
final class AutomationShowPage extends AutomationsPageLayout
{
    #[Hidden, FromContainer(AutomationShowRequest::class)]
    public AutomationShowRequest $request;

    /**
     * The selected place's reader props.
     *
     * @var LiveProp|array<string, mixed>
     */
    #[Computed]
    public LiveProp|array $automationReader {
        get => DataResolver::liveReadOf($this->readerData(...), [AutomationEvent::class]);
    }

    #[Override]
    protected function selectedRecordKey(): Option
    {
        return new Some($this->request->recordId());
    }

    #[Override]
    protected function slotComponent(): Option
    {
        return new Some($this->placePage()->readerComponent());
    }

    #[Override]
    protected function stepsAbove(): array
    {
        return [BreadcrumbData::to($this->title(), $this->listHref())];
    }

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
        $data = $this->placePage()->readerData($record->placeReference(), $record->asResource());

        return $data->toArray();
    }

    /**
     * The page provided by the domain of this automation's home.
     */
    private function placePage(): AutomationPlacePage
    {
        $type = $this->request->record()->placeReference()->type;

        return $this->places->forType($type)->getOrThrow(new NotFoundHttpException());
    }
}
