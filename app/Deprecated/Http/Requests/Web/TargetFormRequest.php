<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Web;

use App\Deprecated\Http\RouteNumber;
use Illuminate\Foundation\Http\FormRequest;
use App\Deprecated\Http\Requests\Web\RouteValueReader;

/**
 * A request of a page about one record: its route names that record, and a request resolved on a route that does not
 * name it throws at once, before anything reads it.
 *
 * @deprecated
 */
abstract class TargetFormRequest extends FormRequest
{
    /**
     * The route parameter that names the record the page is about, such as task.
     */
    abstract protected function targetParameter(): string;

    public function validateResolved(): void
    {
        $this->target();

        parent::validateResolved();
    }

    /**
     * The id of the record the page is about.
     */
    public function targetId(): string
    {
        $value = $this->target();

        return $this->idOf($value);
    }

    /**
     * The number of the record the page is about, for a record its address names by number.
     */
    public function targetNumber(): int
    {
        $value = $this->target();

        return RouteNumber::of($value);
    }

    /**
     * The route's value that names the record the page is about.
     */
    protected function target(): string
    {
        return RouteValueReader::textOf($this, $this->targetParameter());
    }

    /**
     * The id of the record the route value names; a route that names its record by its id hands the value on.
     */
    protected function idOf(string $value): string
    {
        return $value;
    }
}
