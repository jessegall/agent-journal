<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Numbers;

use App\Deprecated\Models\Support\Concerns\IsReadOnly;
use App\Deprecated\Models\Support\Concerns\HasNumber;
use App\Deprecated\Records\Contracts\Numbered;
use App\Deprecated\Records\Exceptions\NumberedModelInvalid;
use App\Deprecated\Records\Exceptions\NumberedModelUndeclared;
use App\Engine\Reflection\Reflector;
use App\Deprecated\Support\Registry;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * The numbered models, found among the models with a link type: a model is numbered by implementing Numbered, and says
 * how by its numberHolder(). Once every link type is registered, a model without the HasNumber trait or sharing a table
 * with another stops the boot; a read-only view over another model's table is left out.
 *
 * @deprecated
 */
final class NumberedTypeRegistry
{
    /**
     * @var Registry<class-string>
     */
    private Registry $modelOfLinkType;

    public function __construct()
    {
        $this->modelOfLinkType = Registry::replacing(NumberedModelUndeclared::for(...));
    }

    public function validateDeclarations(): void
    {
        $tables = Registry::once(NumberedModelInvalid::tableTwice(...), NumberedModelInvalid::tableTwice(...));
        $this->modelOfLinkType = Registry::replacing(NumberedModelUndeclared::for(...));

        foreach (Relation::morphMap() as $linkType => $model) {
            if (! Reflector::factory()->isSubclassOf($model, Numbered::class) || self::isReadOnlyView($model)) {
                continue;
            }

            $this->assertHasNumber($model);

            $this->modelOfLinkType->put($linkType, $model);
            $tables->put(new $model()->getTable(), $model);
        }
    }

    public function assertNumbered(string $linkType): void
    {
        $this->modelOfLinkType->get($linkType);
    }

    /** @param class-string $model */
    private function assertHasNumber(string $model): void
    {
        if (! $this->hasNumbering($model)) {
            throw NumberedModelInvalid::notNumbered($model);
        }
    }

    private function hasNumbering(string $model): bool
    {
        return in_array(HasNumber::class, class_uses_recursive($model), true);
    }

    /**
     * Whether the model only reads another model's rows, as a domain's root over a core table does: it is never made,
     * so it takes no number of its own.
     *
     * @param  class-string  $model
     */
    private static function isReadOnlyView(string $model): bool
    {
        return in_array(IsReadOnly::class, class_uses_recursive($model), true);
    }
}
