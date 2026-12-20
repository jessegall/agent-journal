<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Instructions\Contracts\InstructionComposer;
use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Attributes\DataResolver;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\InstructionPreviewData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\PublicationReviewData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Layouts\ListPageLayout;
use App\Http\Pages\Concerns\HasPublicationReview;
use App\Http\Publishing\PublicationReviewResolver;
use Domain\Instructions\Commands\CreateUserInstruction\CreateUserInstructionCommand;
use Domain\Instructions\Http\Resolvers\InstructionPreviewResolver;
use Domain\Instructions\Models\UserInstruction;
use Domain\Instructions\Support\InstructionFormFactory;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every piece of instructions users wrote, newest first: the list every instructions page shows.
 *
 * @extends ListPageLayout<UserInstruction>
 */
abstract class InstructionsPageLayout extends ListPageLayout
{
    use HasPublicationReview;

    #[Hidden, FromContainer(InstructionComposer::class)]
    public InstructionComposer $composer;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    /**
     * What each agent would get differently, read only when Review changes opens.
     */
    #[DataResolver(PublicationReviewResolver::class)]
    public OptionalProp|PublicationReviewData $review;

    /**
     * Exactly what an agent reads, read only when Preview opens or another agent is chosen.
     */
    #[DataResolver(InstructionPreviewResolver::class)]
    public OptionalProp|InstructionPreviewData $preview;

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function title(): string
    {
        return __('instructions.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function query(): ListSource
    {
        return new ListQuery(UserInstruction::query()->newestFirst());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Book,
            'title' => __('instructions.empty_notice.title'),
            'text' => __('instructions.empty_notice.text'),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog(__('instructions.actions.label'), DialogReferenceData::to(CreateUserInstructionCommand::class));
        $upload = PageActionData::dialog(__('instructions.actions.upload'), InstructionFormFactory::uploadDialog());
        $preview = InstructionPreviewData::openAction();

        return PageActionSetData::withMenu($primary, [$upload, $preview]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function dialogs(): array
    {
        return [InstructionPreviewData::pageDialog(), $this->reviewDialog()];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function creationForms(): array
    {
        $address = ReaderActionAddress::withoutRecord(CreateUserInstructionCommand::class);

        return [InstructionFormFactory::create($address), InstructionFormFactory::upload(route('instructions.upload'))];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function listHref(): string
    {
        return route('instructions.index');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function wayLine(): string
    {
        return __('instructions.landing.way_line');
    }

    /**
     * That every agent reads the shipped pieces before the user's own, and that they cannot be changed here.
     *
     * @return Option<string>
     */
    #[Override]
    final protected function landingLine(): Option
    {
        return new Some(__('instructions.shipped.subtitle'));
    }

    /**
     * The pieces the journal and its domains ship, read only, each with what it is for and the way to its text.
     *
     * @return list<ReaderSectionData>
     */
    #[Override]
    final protected function landingSections(): array
    {
        $pieces = $this->composer->shippedPieces($this->current->actor());
        $lines = array_map(self::lineOf(...), $pieces);

        return [
            ReaderSectionData::from([
                'title' => __('instructions.shipped.title'),
                'lines' => $lines,
            ]),
        ];
    }

    /**
     * One piece: its name and what it is for, leading to its text.
     */
    private static function lineOf(Instruction $piece): ReaderLineData
    {
        $address = route('instructions.built-in', $piece->key);

        return ReaderLineData::linkingTo($piece->label(), $piece->firstSentence(), $address);
    }
}
