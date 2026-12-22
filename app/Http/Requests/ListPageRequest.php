<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The address of a list page: the filter, the words searched for and the page of the list it names.
 */
#[Scoped]
final class ListPageRequest extends FormRequest
{
    /**
     * The search.
     */
    public const string SEARCH = 'search';

    /**
     * The page.
     */
    public const string PAGE = 'page';

    /**
     * The filter.
     */
    public const string FILTER = 'filter';

    /**
     * The filter the address names; none when it names none.
     *
     * @return Option<string>
     */
    public function filterValue(): Option
    {
        return Option::fromValue($this->string(self::FILTER)->toString());
    }

    /**
     * The words searched for, without the white space around them.
     */
    public function searchWords(): string
    {
        return trim($this->string(self::SEARCH)->toString());
    }

    /**
     * The filter, the search and the page the address names, by their names; a value left out is not there.
     *
     * @param  list<string>  $groupNames  the values that hold what else the list is narrowed by
     * @return array<string, mixed>
     */
    public function listValues(array $groupNames = []): array
    {
        $values = $this->only([self::FILTER, self::SEARCH, self::PAGE, ...$groupNames]);

        return array_filter($values);
    }

    /**
     * A link of a query alone, so it stays on the page that shows the list, also when another page read it. A value of
     * null leaves its name out.
     *
     * @param  array<string, string|int|null>  $changes
     * @return string
     */
    public function linkWith(array $changes): string
    {
        $values = http_build_query([...$this->query(), ...$changes]);

        return "?{$values}";
    }

    /**
     * The address holds nothing to validate.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
