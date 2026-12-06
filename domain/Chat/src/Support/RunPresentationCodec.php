<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Bus\Contracts\Events\FactCodec;
use App\States\Contracts\Events\RecordedChange;
use App\States\Data\ChangeOrigin;
use Domain\Chat\Enums\RunPresentation;
use Domain\Chat\Events\RunPresentationChanged;

/**
 * Writes a run's presentation change for a later delivery and reads it back: the run, its revision and presentation,
 * when it first showed and where it came from.
 *
 * @implements FactCodec<RunPresentationChanged>
 */
final readonly class RunPresentationCodec implements FactCodec
{
    public function eventClass(): string
    {
        return RunPresentationChanged::class;
    }

    public function key(): string
    {
        return 'processes.presentation-changed';
    }

    public function version(): int
    {
        return 2;
    }

    /**
     * @param  RunPresentationChanged  $event
     */
    public function encode(RecordedChange $event): array
    {
        return [
            'run_id' => $event->runId,
            'revision' => $event->revision,
            'presentation' => $event->presentation->value,
            'first_shown_at' => $event->firstShownAt,
            'origin' => $event->origin->toFields(),
            'project' => $event->projectKey,
        ];
    }

    public function decode(array $fields, int $version): RunPresentationChanged
    {
        $presentation = RunPresentation::from($fields['presentation']);
        $origin = ChangeOrigin::fromFields($fields['origin']);

        return new RunPresentationChanged(
            $fields['run_id'],
            $fields['revision'],
            $presentation,
            $fields['first_shown_at'],
            $origin,
            $fields['project'],
        );
    }
}
