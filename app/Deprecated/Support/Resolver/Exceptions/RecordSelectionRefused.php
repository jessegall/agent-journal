<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Exceptions;

use RuntimeException;

/**
 * A resolver was asked to read records in a way their model does not accept, such as a scope that does not accept the model.
 *
 * @deprecated
 */
final class RecordSelectionRefused extends RuntimeException
{
    public static function withoutDelegate(string $target): self
    {
        return new self(class_basename($target).' is a target only: name what it resolves as, such as one record or a collection, to read.');
    }

    public static function withoutSelection(string $resolver): self
    {
        return new self(class_basename($resolver).' reads through a hand-written closure, so whether its records exist cannot be asked without reading them: give its maker a scope.');
    }

    public static function outsideJournalBuilder(string $model): self
    {
        return new self(class_basename($model).' does not read through the journal\'s query builder.');
    }

    public static function scopeNotAccepted(string $model, string $scope): self
    {
        return new self(class_basename($model).' does not accept the scope '.class_basename($scope).'.');
    }
}
