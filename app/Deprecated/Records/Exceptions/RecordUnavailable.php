<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Exceptions;

use App\Deprecated\Bus\Contracts\CommandRefusal;
use App\Deprecated\Projects\Exceptions\ModelMissing;
use App\Deprecated\Sharing\Concerns\RendersRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\Exceptions\Concerns\ThrowsLater;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * @deprecated
 */
final class RecordUnavailable extends RuntimeException implements CodedRefusal, CommandRefusal
{
    use RendersRefusal;

    /**
     * @use ThrowsLater<RecordUnavailable>
     */
    use ThrowsLater;

    public static function for(RecordIdentity $record): self
    {
        return new self("{$record->type} {$record->id} does not exist or cannot be assigned by you.");
    }

    /**
     * A record that is missing or that the actor may not read or change, worded the same either way.
     */
    public static function forActor(RecordIdentity $record): self
    {
        return new self("{$record->type} {$record->id} does not exist or is not available to you.");
    }

    /**
     * A row a model could not find for the actor, answered as unavailable like forActor.
     */
    public static function forMissing(ModelMissing $missing): self
    {
        return self::forModel($missing->model, $missing->id);
    }

    /**
     * A child its parent does not have, read with findOrFail through the parent's relation, worded like forActor.
     *
     * @param  ModelNotFoundException<Model>  $missing
     */
    public static function forNotFound(ModelNotFoundException $missing): self
    {
        $idTexts = array_map(strval(...), $missing->getIds());
        $ids = implode(', ', $idTexts);

        return self::forModel($missing->getModel(), $ids);
    }

    /**
     * A row of the model that is missing or hidden from the actor, worded like forActor.
     *
     * @param  class-string<Model>  $model
     */
    public static function forModel(string $model, string $id): self
    {
        return new self(class_basename($model)." {$id} does not exist or is not available to you.");
    }

    /**
     * A row of the model that a read's scope did not find for the actor, worded like forActor.
     *
     * @param  class-string<Model>  $model
     */
    public static function inScope(string $model): self
    {
        return new self('This '.Str::snake(class_basename($model), ' ').' does not exist or is not available to you.');
    }

    /**
     * A record named by its number that is missing or not available to the actor, worded like forActor.
     */
    public static function numbered(string $word, int $number): self
    {
        return new self("{$word} {$number} does not exist or is not available to you.");
    }

    protected function status(): int
    {
        return 404;
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::RecordUnavailable;
    }
}
