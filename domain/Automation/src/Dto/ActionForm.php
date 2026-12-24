<?php

declare(strict_types=1);

namespace Domain\Automation\Dto;

use App\Http\Data\CreationFieldData;
use Domain\Automation\Contracts\ConfiguresAction;

/**
 * The fields an action has of its own, and the names of those it does not work without.
 */
final readonly class ActionForm
{
    /**
     * @param  list<CreationFieldData>  $fields
     * @param  list<string>  $required
     */
    public function __construct(public array $fields = [], public array $required = []) {}

    /**
     * The form the action asks for.
     */
    public static function of(ConfiguresAction $action): self
    {
        return new self($action->fields(), array_keys(array_filter($action->inputFields())));
    }
}
