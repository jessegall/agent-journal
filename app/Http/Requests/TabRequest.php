<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ParsesOptionalInput;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Inertia\Support\Header;

/**
 * A request for values a browser tab keeps over every page. Inertia sends everything a closure gives, so a value that holds
 * others by a key of their own reads here which of them are requested.
 */
#[Scoped]
class TabRequest extends FormRequest
{
    use ParsesOptionalInput;

    /**
     * What separates the segments of a name.
     */
    private const string SEPARATOR = '.';

    /**
     * Whether the request names the values it wants, as every read of a tab does and an opened address does not.
     */
    final public function namesValues(): bool
    {
        return $this->hasHeader(Header::PARTIAL_ONLY);
    }

    /**
     * What is requested within a shared value, by the key of each record in it: the values of that record, or an empty list
     * when the whole record is requested.
     *
     * @param  string  $sharedName
     * @return array<string, list<string>>
     */
    final protected function requestedWithin(string $sharedName): array
    {
        $requested = [];
        $wholeKeys = [];

        foreach (explode(',', (string) $this->header(Header::PARTIAL_ONLY)) as $name) {
            $segments = explode(self::SEPARATOR, $name, 3);

            if ($segments[0] !== $sharedName || ! isset($segments[1])) {
                continue;
            }

            $requested[$segments[1]] ??= [];

            if (count($segments) === 3) {
                $requested[$segments[1]][] = $segments[2];
            } else {
                $wholeKeys[] = $segments[1];
            }
        }

        return array_replace($requested, array_fill_keys($wholeKeys, []));
    }

    /**
     * What a tab sends beside the names is checked by the requests of the domains.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
