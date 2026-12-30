<?php

declare(strict_types=1);

namespace Domain\Secrets\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Secrets\Commands\CreateSecret\CreateSecretCommand;
use Domain\Secrets\Models\Secret;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every secret of the viewer by name: the list every secrets page shows.
 *
 * @extends ListPageLayout<Secret>
 */
abstract class SecretsPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    /**
     * The heading of the secrets page.
     */
    #[Override]
    final public function title(): string
    {
        return __('secrets.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function query(): ListSource
    {
        return new ListQuery(Secret::query()->forActor($this->current->actor())->byName());
    }

    /**
     * The notice shown while there are no secrets.
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(Icon::Lock, __('secrets.empty_notice.title'), __('secrets.empty_notice.text'));
    }

    /**
     * The primary action: a new secret.
     */
    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog(
            __('secrets.actions.label'),
            DialogReferenceData::to(CreateSecretCommand::class),
        );

        return PageActionSetData::withPrimary($primary);
    }

    /**
     * The dialog of a new secret.
     */
    #[Override]
    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::text('name', __('secrets.form.name'), __('secrets.form.name_placeholder')),
            CreationFieldData::password('value', __('secrets.form.value')),
        ];

        $title = __('secrets.creation_forms.title');
        $submit = __('core.frontend.words.save');

        $dialog = DialogReferenceData::to(CreateSecretCommand::class);

        return [CreationFormData::of($dialog, $title, $fields, $submit, route('secrets.store'))];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function listHref(): string
    {
        return route('secrets.index');
    }

    /**
     * What the card for the primary action says it does.
     */
    #[Override]
    final protected function wayLine(): string
    {
        return __('secrets.landing.way_line');
    }

    /**
     * Its landing page holds no count and no record, so nothing that happens changes it.
     */
    #[Override]
    final protected function landingReloadSignals(): array
    {
        return [];
    }
}
