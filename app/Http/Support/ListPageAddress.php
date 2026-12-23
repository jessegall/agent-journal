<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Options\Option;
use Illuminate\Http\Request;

/**
 * The address of a list page: the filter, the words searched for and the page of the list it names.
 */
final readonly class ListPageAddress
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

    public function __construct(public Request $request) {}

    /**
     * The filter the address names; none when it names none.
     *
     * @return Option<string>
     */
    public function filterValue(): Option
    {
        return Option::fromValue($this->request->string(self::FILTER)->toString());
    }

    /**
     * The value the address gives a group the list is narrowed by; blank when it gives none.
     */
    public function groupValue(string $name): string
    {
        return $this->request->string($name)->toString();
    }

    /**
     * The words searched for, without the white space around them.
     */
    public function searchWords(): string
    {
        return trim($this->request->string(self::SEARCH)->toString());
    }

    /**
     * The filter, the search and the page the address names, by their names; a value left out is not there.
     *
     * @param  list<string>  $groupNames  the values that hold what else the list is narrowed by
     * @return array<string, mixed>
     */
    public function listValues(array $groupNames = []): array
    {
        $values = $this->request->only([self::FILTER, self::SEARCH, self::PAGE, ...$groupNames]);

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
        $values = http_build_query([...$this->request->query(), ...$changes]);

        return "?{$values}";
    }
}
