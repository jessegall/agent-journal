<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Dto\ProcessObservation;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Resources\ProcessResource;
use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use App\Http\Menus\RecordMenu;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Pages\Contracts\PlacedResolver;
use Carbon\CarbonImmutable;
use Domain\Chat\Data\ChatProcessData;
use Domain\Chat\Data\CommandCardData;
use Domain\Chat\Http\CommandCard;
use Domain\Chat\Http\Requests\ChatProcessRequest;
use Override;

/**
 * Reads the process open in the panel beside a chat, with all it printed.
 *
 * @implements PageResolver<ChatProcessData>
 */
final readonly class ChatProcessDataResolver implements PageResolver, PlacedResolver
{
    public function __construct(private ChatProcessRequest $request) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ChatProcessData
    {
        return $this->request->observation()->map($this->shownOf(...))->getOrCall(self::goneProcess(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function place(): RecordReference
    {
        return RecordReference::to(Process::class, $this->request->recordId());
    }

    /**
     * The process under its name, with its type, its state and the menu of its card.
     */
    private function shownOf(ProcessObservation $observation): ChatProcessData
    {
        $record = RecordReference::to(Process::class, $observation->process->id);
        $href = CommandCard::addressOf($this->request->inboxId(), $record->id);
        $card = CommandCardData::ofObservation($observation, $href, CarbonImmutable::now())
            ->withStop($observation->process);

        $menu = RecordMenu::referenceTo($record);

        $meta = self::metaOf($observation->process, $card->label);

        $reader = RecordReaderData::ofStatus($card->title, $card->icon, $card->iconStatus->get(), $meta)
            ->withMenuReference($menu);

        return new ChatProcessData($reader, new Some($card));
    }

    /**
     * The words under the name: what the process is, with the number agents call it by.
     */
    private static function metaOf(ProcessResource $process, string $label): string
    {
        return $process->number->map(static fn (int $number): string => __('chat.command_card.numbered_label', [
            'type' => $label,
            'number' => $number,
        ]))->getOrElse($label);
    }

    /**
     * What stands in the place of a process that is no longer kept.
     */
    private static function goneProcess(): ChatProcessData
    {
        $reader = RecordReaderData::titled(__('chat.command_card.label'))
            ->withIcon(Icon::Command)
            ->withEmptyText(__('chat.pages.process.no_longer_kept'));

        return new ChatProcessData($reader, new None());
    }
}
