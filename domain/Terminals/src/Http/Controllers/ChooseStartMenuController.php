<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Http\TerminalMenus\Actions\Start;
use App\Http\TerminalMenus\Data\MenuResponseData;
use Domain\Terminals\Data\StartChatActionData;
use Domain\Terminals\Enums\StartNotice;
use Domain\Terminals\Http\Requests\ChooseStartMenuRequest;
use Domain\Terminals\Menus\StartMenuReader;
use Symfony\Component\HttpFoundation\Response;

/**
 * Takes a choice on the start screen: an item opens its list, an option of a list goes back to the start screen with it
 * chosen, and Start gives the chat to start. A screen made from what has changed since is refused with 409, and an
 * option that is not offered with 422, each answered with the start screen and a notice.
 */
final readonly class ChooseStartMenuController
{
    public function __construct(private StartMenuReader $reader) {}

    /**
     * The next screen, the chat to start, or the start screen with a notice as the refusal.
     */
    public function __invoke(ChooseStartMenuRequest $request): MenuResponseData|StartChatActionData|Response
    {
        $isMadeFromCurrent = $this->isMadeFromCurrentOptions($request);

        if (! $isMadeFromCurrent) {
            return $this->refusal($request, StartNotice::Changed, Response::HTTP_CONFLICT);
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
     * An item of the start screen opens its list, Start gives the chat to start, and any other button is refused.
     */
    private function nextOnStart(ChooseStartMenuRequest $request): MenuResponseData|StartChatActionData|Response
    {
        $project = $request->project();
        $selection = $request->selection();
        $button = $request->button();
        $isChosenItem = in_array($button, StartMenuReader::CHOSEN_ITEMS, true);

        if ($isChosenItem) {
            $address = route('terminals.menus.choose', [], false);

            return $this->reader->choiceMenuOf($project, $selection, $button, $address)->toMenuResponse();
        }

        $isStart = $button === new Start()->name();

        if (! $isStart) {
            return $this->refusal($request, StartNotice::Refused, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $resolved = $this->reader->resolved($project, $selection);
        $values = $this->reader->valuesOf($project, $resolved);

        return StartChatActionData::from([
            'action' => 'start',
            'values' => $values,
        ]);
    }

    /**
     * An option of a list goes back to the start screen with it chosen, once it is offered.
     */
    private function nextOnList(ChooseStartMenuRequest $request): MenuResponseData|Response
    {
        $project = $request->project();
        $selection = $request->selection();
        $item = $request->item();
        $option = $request->button();
        $isOffered = $this->reader->isOffered($project, $selection, $item, $option);

        if (! $isOffered) {
            return $this->refusal($request, StartNotice::Refused, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $chosen = $this->reader->chosen($project, $selection, $item, $option);

        return $this->reader->startMenuOf($project, $chosen)->toMenuResponse();
    }

    /**
     * The start screen as the choices stand now, with the notice, answered with the refusal's status.
     */
    private function refusal(ChooseStartMenuRequest $request, StartNotice $notice, int $status): Response
    {
        $project = $request->project();
        $selection = $request->selection();
        $menu = $this->reader->noticedMenuOf($project, $selection, $notice)->toMenuResponse();

        return $menu->toResponse($request)->setStatusCode($status);
    }
}
