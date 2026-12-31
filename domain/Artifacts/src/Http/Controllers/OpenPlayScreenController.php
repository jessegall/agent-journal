<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use Domain\Artifacts\Commands\TakePlayTicket\TakePlayTicketCommand;
use Domain\Artifacts\Enums\PlayTicketType;
use Domain\Artifacts\Http\Play\PlayAnswer;
use Domain\Artifacts\Http\Play\PlayHeaders;
use Domain\Artifacts\Http\Requests\OpenPlayScreenRequest;
use Domain\Artifacts\Models\ArtifactPlaying;
use Domain\Artifacts\Support\ArtifactDisk;
use Domain\Artifacts\Support\StillRules;

/**
 * Takes the one-time code of the frame and gives the playing file behind its wall.
 */
final readonly class OpenPlayScreenController
{
    public function __construct(private CommandBus $commands, private StillRules $rules, private ArtifactDisk $disk) {}

    /**
     * @param  OpenPlayScreenRequest  $request
     * @return PlayAnswer
     */
    public function __invoke(OpenPlayScreenRequest $request): PlayAnswer
    {
        if (! $request->isFromOwnPage()) {
            return PlayAnswer::refused();
        }

        foreach ($request->ticket() as $sent) {
            return $this->screenOf($request, $sent);
        }

        return PlayAnswer::refused();
    }

    /**
     * The screen the one-time code opens; refused when it opens none.
     */
    private function screenOf(OpenPlayScreenRequest $request, string $sent): PlayAnswer
    {
        $entry = $this->commands->dispatch(new TakePlayTicketCommand(
            $sent,
            PlayTicketType::Frame,
            $request->senderOrigin(),
            $request->getSchemeAndHttpHost(),
        ));

        foreach ($entry as $opened) {
            foreach (ArtifactPlaying::findById($opened->playingId) as $playing) {
                foreach ($playing->fileMadeBy($this->rules->number()) as $digest) {
                    $body = new Some($this->disk->read($digest));

                    return new PlayAnswer(PlayAnswer::HTTP_OK, PlayHeaders::screen($opened->journalOrigin), $body);
                }
            }
        }

        return PlayAnswer::refused();
    }
}
