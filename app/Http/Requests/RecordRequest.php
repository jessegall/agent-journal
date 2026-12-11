<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The request of a page about one record: its subclass names the route value that holds the record's id and gives the
 * record itself through the domain's store.
 */
abstract class RecordRequest extends FormRequest
{
    /**
     * The record the address names; not found when it does not exist.
     */
    abstract public function record(): Model;

    /**
     * The id of the record the address names.
     */
    final public function recordId(): string
    {
        return (string) $this->route($this->routeParameter());
    }

    /**
     * The name of the route value that holds the record's id.
     */
    abstract protected function routeParameter(): string;

    /**
     * A page request has no input of its own to check.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The domain store the record is read through, made by the container.
     *
     * @template TStore of object
     *
     * @param  class-string<TStore>  $class
     * @return TStore
     */
    final protected function makeStore(string $class): object
    {
        return $this->container->make($class);
    }
}
