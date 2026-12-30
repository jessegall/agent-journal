<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Layouts;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Publishing\Events\PublicationStandingEvent;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\Dialog;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\ShippedPartData;
use App\Http\Data\ShippedStateData;
use App\Http\Dto\EditorCommandSet;
use App\Http\Layouts\RecordEditorPageLayout;
use App\Http\Publishing\Contracts\PublicationReviewReader;
use App\Http\Publishing\PublicationReviewDialog;
use App\Http\Requests\WrittenTextRequest;
use Domain\Skills\Commands\PublishSkill\PublishSkillCommand;
use Domain\Skills\Commands\RestoreSkill\RestoreSkillCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Data\SkillActionsData;
use Domain\Skills\Events\SkillEvent;
use Domain\Skills\Http\Requests\SkillRequest;
use Domain\Skills\Http\Resolvers\SkillOriginalsResolver;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The full page a skill is read and written on. Agents keep the text they have until it is published to them.
 */
#[Dialog(PublicationReviewDialog::class)]
abstract class SkillEditorPageLayout extends RecordEditorPageLayout
{
    #[Hidden, FromContainer(SkillRequest::class)]
    public SkillRequest $request;

    #[Hidden, FromContainer(PublicationReviewReader::class)]
    public PublicationReviewReader $publications;

    /**
     * The changed parts of a shipped skill beside the original, read when a user asks to see it.
     *
     * @var OptionalProp|list<ShippedPartData>
     */
    #[DataCollectionOf(ShippedPartData::class)]
    #[DataResolver(SkillOriginalsResolver::class)]
    public OptionalProp|array $originals;

    #[Override]
    final protected function canBeShipped(): bool
    {
        return true;
    }

    #[Override]
    final protected function shippedState(): Option
    {
        $skill = $this->request->record();

        if ($skill->isRemoved()) {
            return new None();
        }

        return ShippedStateData::of($skill, $skill->id, SkillActionsData::shippedCommands());
    }

    #[Override]
    final protected function textRequest(): WrittenTextRequest
    {
        return $this->request;
    }

    #[Override]
    final protected function isLocked(): bool
    {
        return $this->request->record()->isRemoved();
    }

    #[Override]
    final protected function commands(): EditorCommandSet
    {
        return new EditorCommandSet(UpdateSkillCommand::class, PublishSkillCommand::class, RestoreSkillCommand::class);
    }

    #[Override]
    final protected function pendingAction(): Option
    {
        return $this->publications->pendingAction(DialogReferenceData::to(PublicationReviewDialog::class));
    }

    #[Override]
    final protected function routeName(): string
    {
        return 'skills';
    }

    #[Override]
    final protected function listTitle(): string
    {
        return __('skills.title');
    }

    #[Override]
    final protected function panelLayout(): string
    {
        return SkillPanelPageLayout::class;
    }

    #[Override]
    final protected function routeValues(): array
    {
        return ['skill' => $this->request->recordId()];
    }

    #[Override]
    final protected function reloadSignals(): array
    {
        return [SkillEvent::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function actionReloadSignals(): array
    {
        return [PublicationStandingEvent::class];
    }
}
