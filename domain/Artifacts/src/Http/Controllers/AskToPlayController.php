<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Http\Responses\PageActionResponder;
use Domain\Artifacts\Commands\AskToPlay\AskToPlayCommand;
use Domain\Artifacts\Dto\PlayAsk;
use Domain\Artifacts\Http\Data\PlayAskData;
use Domain\Artifacts\Http\Requests\AskToPlayRequest;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Support\PlayBrowser;
use Domain\Artifacts\Support\PlayDoor;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Answers a press on Play with the one-time code the page sends on to the door.
 */
#[Policy(Artifact::class, Authorize::Use)]
#[Policy(Artifact::class, Authorize::Read)]
final readonly class AskToPlayController
{
    public const string ANSWER = 'play';

    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responder,
        private PlayDoor $door,
        private PlayBrowser $browser,
    ) {}

    public function __invoke(AskToPlayRequest $request): RedirectResponse
    {
        $journalOrigin = $request->getSchemeAndHttpHost();
        $mayPlay = $this->browser->mayPlay((string) $request->header('Sec-CH-UA'));

        $offered = $mayPlay ? $this->door->of($journalOrigin) : new None();

        foreach ($offered as $door) {
            $asked = $this->commands->dispatch(new AskToPlayCommand(
                $request->recordId(),
                $request->integer('version'),
                $journalOrigin,
                $door,
            ));

            return $this->responder->backWithValue(self::ANSWER, $this->answerTo($asked)->toArray());
        }

        throw new NotFoundHttpException();
    }

    private function answerTo(PlayAsk $asked): PlayAskData
    {
        if ($asked->ticket->isDefined()) {
            return new PlayAskData($asked->ticket);
        }

        if ($asked->reason->isDefined()) {
            return new PlayAskData();
        }

        return new PlayAskData(line: new Some(__('artifacts.play.making')));
    }
}
