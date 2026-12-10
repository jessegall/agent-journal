<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Support;

use App\Deprecated\Http\Enums\PageData;
use Illuminate\Database\Eloquent\Model;
use PhpOption\Option;

/**
 * The model whose read policy owns each list, registered by the module that owns the list's query.
 *
 * @deprecated
 */
final class ListReadRegistry
{
    /**
     * @var array<string, class-string<Model>>
     */
    private array $models = [];

    /**
     * @param  class-string<Model>  $model
     */
    public function register(PageData $data, string $model): void
    {
        $this->models[$data->value] = $model;
    }

    /**
     * @return Option<class-string<Model>>
     */
    public function modelOf(PageData $data): Option
    {
        return Option::fromArraysValue($this->models, $data->value);
    }
}
