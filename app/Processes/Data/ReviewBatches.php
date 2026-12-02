<?php

declare(strict_types=1);

namespace App\Processes\Data;

use App\CommandRules\Data\CommandShape;
use App\Processes\Enums\ReviewLimit;
use Spatie\LaravelData\Dto;

/**
 * Shapes split for classification by agents: batches within the count and character caps, and the shapes too long to
 * send at all.
 */
final class ReviewBatches extends Dto
{
    /**
     * @param  list<list<CommandShape>>  $batches
     * @param  list<CommandShape>  $tooLong
     */
    private function __construct(public readonly array $batches, public readonly array $tooLong) {}

    /**
     * @param  list<CommandShape>  $shapes
     */
    public static function of(array $shapes): self
    {
        $batches = [];
        $batch = [];
        $characters = 0;

        foreach ($shapes as $shape) {
            if ($shape->isTooLongForReview()) {
                continue;
            }

            $isFull = count($batch) === ReviewLimit::BatchShapes->value
                || ReviewLimit::BatchCharacters->isPassedBy($characters + $shape->length());

            if ($batch !== [] && $isFull) {
                $batches[] = $batch;
                $batch = [];
                $characters = 0;
            }

            $batch[] = $shape;
            $characters += $shape->length();
        }

        return new self(
            $batch === [] ? $batches : [
                ...$batches,
                $batch,
            ],
            array_values(array_filter($shapes, fn (CommandShape $shape) => $shape->isTooLongForReview())),
        );
    }
}
