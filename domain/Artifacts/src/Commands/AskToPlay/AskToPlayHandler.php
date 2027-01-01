<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\AskToPlay;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Some;
use Domain\Artifacts\Dto\PlayAsk;
use Domain\Artifacts\Enums\PlayTicketType;
use Domain\Artifacts\Enums\ScreenState;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Jobs\MakePlayingFile;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactFile;
use Domain\Artifacts\Models\ArtifactPlaying;
use Domain\Artifacts\Models\ArtifactPlayTicket;
use Domain\Artifacts\Support\LinkSharer;
use Domain\Artifacts\Support\PlayRules;
use Generator;

#[Handles(AskToPlayCommand::class)]
final readonly class AskToPlayHandler extends CommandHandler
{
    public function __construct(private LinkSharer $sharer, private PlayRules $rules) {}

    /**
     * Gives a one-time code when the playing file is there; else has it made, once for all who ask.
     *
     * @param  AskToPlayCommand  $command
     * @param  Actor  $actor
     * @param  Artifact  $artifact
     * @return Generator<int, MakePlayingFile, mixed, PlayAsk>
     */
    public function handle(AskToPlayCommand $command, Actor $actor, Artifact $artifact): Generator
    {
        $this->sharer->personOf($actor)->getOrThrow(LinkRefused::personOnly());

        $version = $artifact->playableVersion($command->version)
            ->getOrThrow(ArtifactRefused::versionMissing($command->version));

        [$playing, $isNew] = ArtifactPlaying::openFor($version->id);

        $reset = ! $isNew && $playing->waitAgain($this->rules->number());

        if ($reset) {
            foreach ($playing->file_digest as $digest) {
                ArtifactFile::detachFinished($version->id, $digest);
            }
        }

        if ($isNew || $reset) {
            yield new MakePlayingFile($version->id);

            return new PlayAsk();
        }

        if ($playing->fileMadeBy($this->rules->number())->isDefined()) {
            $ticket = ArtifactPlayTicket::issue(
                $playing->id,
                PlayTicketType::Page,
                $command->journalOrigin,
                $command->doorOrigin,
            );

            return new PlayAsk(ticket: new Some($ticket));
        }

        if ($playing->state->is(ScreenState::NotShown)) {
            return new PlayAsk(reason: new Some($playing->reason->getOrElse($playing->state->value)));
        }

        return new PlayAsk();
    }
}
