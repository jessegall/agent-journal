<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests\Concerns;

use App\Engine\Options\Option;
use Illuminate\Http\Request;

/**
 * Gives a request that is passed on the headers of its own that go along.
 *
 * @phpstan-require-extends Request
 */
trait ResolvesNamedHeaders
{
    /**
     * The headers with one of the names that the request holds.
     *
     * @param  list<string>  $names
     * @return array<string, string>
     */
    private function headersNamed(array $names): array
    {
        $headers = [];

        foreach ($names as $name) {
            foreach (Option::fromValue($this->header($name)) as $value) {
                $headers[$name] = $value;
            }
        }

        return $headers;
    }
}
