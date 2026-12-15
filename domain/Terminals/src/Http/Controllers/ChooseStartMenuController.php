<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Http\TerminalMenus\Data\MenuResponseData;
use Domain\Terminals\Data\StartChatActionData;
use Domain\Terminals\Exceptions\StartChoiceRefused;
use Domain\Terminals\Http\Requests\ChooseStartMenuRequest;
use Domain\Terminals\Menus\StartMenuReader;

/**
 * Takes a choice on the start screen: an item opens its list, an option of a list goes back to the start screen with it
 * chosen, and Start gives the chat to start. A screen made from what has changed since is refused with 409, and an
 * option that is not offered with 422.
 */
final readonly class ChooseStartMenuController
{
    public function __construct(private StartMenuReader $reader) {}

    /**
     * The next screen, or the chat to start.
     */
    public function __invoke(ChooseStartMenuRequest $request): MenuResponseData|StartChatActionData
    {
        $isMadeFromCurrent = $this->isMadeFromCurrentOptions($request);

        if (! $isMadeFromCurrent) {
            throw StartChoiceRefused::changed();
        }

        $isStart = $request->screen() === 'start';

        if ($isStart) {
            return $this->nextOnStart($request);
        }

        return $this->nextOnList($request);
    }

    /**
     * Whether the screen was made from the programs, accounts, models and efforts offered now.
     */
    private function isMadeFromCurrentOptions(ChooseStartMenuRequest $request): bool
    {
        $project = $request->project();
        $selection = $request->selection();

        return $this->reader->revisionOf($project, $selection) === $request->revision();
    }

    /**
     * An item of the start screen opens its list; Start gives the chat to start.
     */
    private function nextOnStart(ChooseStartMenuRequest $request): MenuResponseData|StartChatActionData
    {
        $project = $request->project();
        $selection = $request->selection();
        $button = $request->button();
        $isChosenItem = in_array($button, StartMenuReader::CHOSEN_ITEMS, true);

        if ($isChosenItem) {
            $address = route('terminals.menus.choose', [], false);

            return $this->reader->choiceMenuOf($project, $selection, $button, $address)->toMenuResponse();
        }

        return StartChatActionData::from(['action' => 'start', 'values' => $selection->values()]);
    }

    /**
     * An option of a list goes back to the start screen with it chosen, once it is offered.
     */
    private function nextOnList(ChooseStartMenuRequest $request): MenuResponseData
    {
        $project = $request->project();
        $selection = $request->selection();
        $item = $request->item();
        $option = $request->button();
        $isOffered = $this->reader->isOffered($project, $selection, $item, $option);

        if (! $isOffered) {
            throw StartChoiceRefused::notOffered($item);
        }

        $chosen = $this->reader->chosen($project, $selection, $item, $option);

        return $this->reader->startMenuOf($project, $chosen)->toMenuResponse();
    }
}
