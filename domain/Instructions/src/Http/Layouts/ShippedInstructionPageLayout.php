<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Layouts;

use App\Engine\Instructions\PlaceholderWords;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Reflection\Reflector;
use App\Http\Actions\ReaderActionAddress;
use App\Http\AppContext\BreadcrumbData;
use App\Http\Attributes\DataResolver;
use App\Http\Data\EditorFieldsData;
use App\Http\Data\EditorTextData;
use App\Http\Data\ShippedPartData;
use App\Http\Data\ShippedStateData;
use App\Http\Layouts\EditorPageLayout;
use Domain\Instructions\Commands\UpdateShippedInstruction\UpdateShippedInstructionCommand;
use Domain\Instructions\Data\ShippedInstructionActionsData;
use Domain\Instructions\Events\ShippedInstructionEvent;
use Domain\Instructions\Http\Requests\ShippedInstructionRequest;
use Domain\Instructions\Http\Resolvers\ShippedInstructionOriginalsResolver;
use Domain\Instructions\Models\ShippedInstruction;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * One instruction the journal or a domain ships, on its full page, where a user writes their own text of it.
 */
abstract class ShippedInstructionPageLayout extends EditorPageLayout
{
    #[Hidden, FromContainer(ShippedInstructionRequest::class)]
    public ShippedInstructionRequest $request;

    #[Hidden, FromContainer(PlaceholderWords::class)]
    public PlaceholderWords $words;

    /**
     * The changed parts of a shipped instruction beside the original, read when a user asks to see it.
     *
     * @var OptionalProp|list<ShippedPartData>
     */
    #[DataCollectionOf(ShippedPartData::class)]
    #[DataResolver(ShippedInstructionOriginalsResolver::class)]
    public OptionalProp|array $originals;

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function title(): string
    {
        return $this->request->piece()->label();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function textOf(): EditorTextData
    {
        $piece = $this->request->piece();
        $body = $this->words->shown($piece->textUnderTitle());

        return EditorTextData::from([
            'key' => $piece->key,
            'title' => $piece->label(),
            'shownTitle' => $piece->label(),
            'titleName' => 'name',
            'body' => $body,
            'textVersion' => crc32($body),
            'authorName' => $piece->section->label(),
            'authorLine' => __('instructions.shipped.about'),
            'saveHref' => $this->saveHref(),
            'fields' => EditorFieldsData::from(['isTitleFixed' => true]),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function canBeShipped(): bool
    {
        return true;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function shippedState(): Option
    {
        foreach ($this->record() as $instruction) {
            $commands = ShippedInstructionActionsData::shippedCommands();

            return ShippedStateData::of($instruction, $instruction->id, $commands);
        }

        return new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function stepsAbove(): array
    {
        return [BreadcrumbData::to(__('instructions.title'), route('instructions.index'))];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function panelLayout(): string
    {
        return ShippedInstructionPanelPageLayout::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function textHref(): string
    {
        return route('instructions.built-in', $this->routeValues());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function routeValues(): array
    {
        return ['piece' => $this->request->piece()->key];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function reloadSignals(): array
    {
        return [ShippedInstructionEvent::class];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function textRecords(): array
    {
        $records = [];

        foreach ($this->record() as $instruction) {
            $records[] = RecordReference::of($instruction);
        }

        return $records;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function openPanelPage(): Option
    {
        $isPanel = in_array($this->panelLayout(), Reflector::of(static::class)->typeNames(), true);

        return Option::when($isPanel, static::class);
    }

    /**
     * Where the user's text of the piece is saved; none before the journal has its record.
     *
     * @return Option<string>
     */
    private function saveHref(): Option
    {
        $command = UpdateShippedInstructionCommand::class;

        return $this->record()->map(
            static fn (ShippedInstruction $instruction): string => ReaderActionAddress::of(
                $command,
                $instruction->id,
                ReaderActionAddress::QUIET,
            ),
        );
    }

    /**
     * The record of the piece the address names.
     *
     * @return Option<ShippedInstruction>
     */
    private function record(): Option
    {
        return $this->request->record();
    }
}
