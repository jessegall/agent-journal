<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\LearnShellClassification;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Classifying\Embedding\SegmentShape;
use App\Engine\Shell\Data\LearnShellClassificationData;
use App\Engine\Shell\Dtos\CreateLearnedClassification;
use App\Engine\Shell\Models\LearnedClassification;

#[Handles(LearnShellClassificationCommand::class)]
final readonly class LearnShellClassificationHandler extends CommandHandler
{
    public function __construct(private SegmentShape $shapes) {}

    /**
     * Keeps the actions for the shape of the segment the agent classified, replacing those kept for it before.
     */
    public function handle(Actor $actor, LearnShellClassificationData $data): LearnedClassification
    {
        $shape = $this->shapes->ofCommand($data->segment);
        $learned = LearnedClassification::query()->ofShape($shape)->option();

        if ($learned->isEmpty()) {
            $program = explode(' ', $shape, 2)[0];

            $created = CreateLearnedClassification::from([
                'shape' => $shape,
                'program' => $program,
                'actions' => $data->actions,
            ]);

            return LearnedClassification::create($actor, $created);
        }

        $learned->get()->updateActions($actor, $data->actions);

        return $learned->get();
    }
}
