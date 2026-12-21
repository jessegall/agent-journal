<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Data\JournalResource;
use App\Engine\Domains\Contracts\ApiRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The request of a page about one record: its subclass names the route value that holds the record's id and gives the
 * record itself through the domain's API.
 */
abstract class RecordRequest extends FormRequest
{
    /**
     * The route value that holds the id of a record open in the panel beside another page.
     */
    protected const string PANEL_PARAMETER = 'record';

    /**
     * The record the address names, as what its domain's API gives when it is another domain's; not found when it does not exist.
     */
    abstract public function record(): Model|JournalResource|ApiRecord;

    /**
     * The id of the record the address names; a panel beside another page names it by a value of its own.
     */
    final public function recordId(): string
    {
        $panelRecordId = $this->route(self::PANEL_PARAMETER);

        return (string) $this->route($this->routeParameter(), $panelRecordId);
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
     * The domain's API the record is read through, made by the container.
     *
     * @template TApi of object
     *
     * @param  class-string<TApi>  $class
     * @return TApi
     */
    final protected function makeApi(string $class): object
    {
        return $this->container->make($class);
    }
}
