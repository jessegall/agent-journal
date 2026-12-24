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
use Domain\Automation\Data\AutomationDraftData;
use Domain\Automation\Events\AutomationDraftEvent;
use Domain\Automation\Http\Layouts\AutomationsPageLayout;
use Domain\Automation\Http\Requests\AutomationDraftRequest;
use Domain\Automation\Http\Resolvers\AutomationDraftReader;
use Domain\Automation\Models\AutomationDraft;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A draft beside the list: what is filled in, each value changed where it stands, and what is left.
 */
#[TypeScript]
#[PageRequest(AutomationDraftRequest::class)]
#[Policy(AutomationDraft::class, Authorize::Read)]
#[Route('/automations/{draft}/draft', 'automation_drafts.show')]
final class AutomationDraftPage extends AutomationsPageLayout
{
    #[Hidden, FromContainer(AutomationDraftRequest::class)]
    public AutomationDraftRequest $request;

    #[Hidden, FromContainer(AutomationDraftReader::class)]
    public AutomationDraftReader $reader;

    /**
     * The draft, read again as anybody changes it.
     */
    #[Computed]
    public LiveProp|AutomationDraftData $draft {
        get => DataResolver::liveReadOf($this->readDraft(...), [AutomationDraftEvent::class]);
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
        return self::relativeComponent('components/draft/DraftReader');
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
     * Reads the draft for the viewer.
     */
    private function readDraft(): AutomationDraftData
    {
        return $this->reader->dataOf($this->request->record());
    }
}
