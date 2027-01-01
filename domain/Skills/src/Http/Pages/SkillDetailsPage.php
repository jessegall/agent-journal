<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Pages;

use App\Engine\Triggers\Data\TriggerFormData;
use App\Engine\Triggers\Data\TriggerPluralData;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\EditorDetailData;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Skills\Http\Data\SkillTriggersData;
use Domain\Skills\Http\Layouts\SkillPanelPageLayout;
use Domain\Skills\Http\Requests\SkillDetailsRequest;
use Domain\Skills\Http\Resolvers\SkillDetailsReader;
use Domain\Skills\Http\Resolvers\SkillTriggerFormsResolver;
use Domain\Skills\Http\Resolvers\SkillTriggerPluralsResolver;
use Domain\Skills\Http\Resolvers\SkillTriggersReader;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The summary, the status and the facts of a skill beside its text.
 */
#[TypeScript]
#[PageRequest(SkillDetailsRequest::class)]
#[PanelComponent('components/panel/SkillDetailsPanel')]
#[ChildScreen('details', 'skills.details', 'core.editor.details', Icon::Settings, 30)]
final class SkillDetailsPage extends SkillPanelPageLayout
{
    /**
     * @var LiveProp|list<EditorDetailData>
     */
    #[DataResolver(SkillDetailsReader::class)]
    #[DataCollectionOf(EditorDetailData::class)]
    public LiveProp|array $details;

    #[DataResolver(SkillTriggersReader::class)]
    public LiveProp|SkillTriggersData $triggers;

    /**
     * The triggers that can be chosen, read when a user adds or opens one.
     *
     * @var OptionalProp|list<TriggerFormData>
     */
    #[DataCollectionOf(TriggerFormData::class)]
    #[DataResolver(SkillTriggerFormsResolver::class)]
    public OptionalProp|array $triggerForms;

    /**
     * The forms the typed words count in, read when a user asks to see them.
     *
     * @var OptionalProp|list<TriggerPluralData>
     */
    #[DataCollectionOf(TriggerPluralData::class)]
    #[DataResolver(SkillTriggerPluralsResolver::class)]
    public OptionalProp|array $triggerPlurals;
}
