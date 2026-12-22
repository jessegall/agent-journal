<?php

declare(strict_types=1);

namespace App\Http\Scopes;

use App\Http\Pages\Contracts\ScopeValue;
use App\Http\Requests\RecordRequest;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use Override;

/**
 * The value one method of the record the address names gives, such as the ids of the members a group holds.
 */
final readonly class RecordValue implements ScopeValue
{
    /**
     * @param  class-string<RecordRequest>  $recordRequest  the request that reads the record the address names
     * @param  string  $method  a method of the record that takes nothing
     */
    public function __construct(private string $recordRequest, private string $method) {}

    /**
     * The value the method of the record gives.
     *
     * @return string|list<string>
     */
    #[Override]
    public function of(Request $request, Container $container): string|array
    {
        $recordRequest = $this->recordRequest::createFrom($request);
        $value = $recordRequest->record()->{$this->method}();

        if (is_array($value)) {
            return array_values(array_filter($value, is_string(...)));
        }

        return strval($value);
    }
}
