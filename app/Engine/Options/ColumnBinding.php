<?php

declare(strict_types=1);

namespace App\Engine\Options;

use Illuminate\Database\Eloquent\Model;

/**
 * The model column an Option was read from.
 */
final readonly class ColumnBinding
{
    public function __construct(
        private Model $model,
        private string $column,
    ) {}

    /**
     * Writes the empty value to the column.
     */
    public function clear(): void
    {
        $this->model->setAttribute($this->column, new None());
    }
}
