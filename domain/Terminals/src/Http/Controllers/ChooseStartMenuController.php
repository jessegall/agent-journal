<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Engine\Options\Option;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Data\MenuResponseData;
use Domain\Terminals\Data\StartChatActionData;
use Domain\Terminals\Enums\StartItem;
use Domain\Terminals\Enums\StartNotice;
use Domain\Terminals\Http\Requests\ChooseStartMenuRequest;
use Domain\Terminals\Menus\StartMenuReader;
use Domain\Terminals\Menus\StartOptions;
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
        $options = $this->reader->optionsFor($request->ownerId(), $request->selection());

        if ($options->revision() !== $request->revision()) {
            return $this->refusal($request, $options, StartNotice::Changed, Response::HTTP_CONFLICT);
        }

        if ($request->screen() === 'start') {
            return $this->nextOnStart($request, $options);
        }

        return $this->nextOnList($request, $options);
    }

    /**
     * An item of the start screen opens its list, Start gives the chat to start, and any other button is refused.
     */
    private function nextOnStart(
        ChooseStartMenuRequest $request,
        StartOptions $options,
    ): MenuResponseData|StartChatActionData|Response {
        $button = $request->button();

        foreach (Option::fromValue(StartItem::tryFrom($button)) as $item) {
            $address = route('terminals.menus.choose', [], false);

            return $this->reader->choiceMenuOf($request->project(), $options, $item, $address)->toMenuResponse();
        }

        if ($button !== MenuAction::start()->name()) {
            return $this->refusal($request, $options, StartNotice::Refused, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return StartChatActionData::from([
            'action' => 'start',
            'values' => $options->values(),
        ]);
    }

    /**
     * An option of a list goes back to the start screen with it chosen, once it is offered.
     */
    private function nextOnList(ChooseStartMenuRequest $request, StartOptions $options): MenuResponseData|Response
    {
        $project = $request->project();
        $option = $request->button();

        foreach ($request->item()->filter($options->offers(?, $option)) as $item) {
            $chosen = $this->reader->optionsFor($request->ownerId(), $options->given->choosing($item, $option));

            return $this->reader->startMenuOf($project, $chosen)->toMenuResponse();
        }

        return $this->refusal($request, $options, StartNotice::Refused, Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    /**
     * The start screen as the choices stand now, with the notice, answered with the refusal's status.
     */
    private function refusal(
        ChooseStartMenuRequest $request,
        StartOptions $options,
        StartNotice $notice,
        int $status,
    ): Response {
        $menu = $this->reader->noticedMenuOf($request->project(), $options, $notice)->toMenuResponse();

        return $menu->toResponse($request)->setStatusCode($status);
    }
}
