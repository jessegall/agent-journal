<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Options\Option;
use Illuminate\Http\Request;
use Illuminate\Container\Attributes\Scoped;

/**
 * The address of a list page: the filter, the chat, the words searched for and the page of the list it names.
 */
#[Scoped]
final readonly class ListPageAddress
{
    public const string SEARCH = 'search';

    public const string PAGE = 'page';

    public const string FILTER = 'filter';

    public const string CHAT = 'chat';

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
     * The filter, the chat, the search and the page the address names, by their names; a value left out is not there.
     *
     * @param  list<string>  $groupNames  the values that hold what else the list is narrowed by
     * @return array<string, mixed>
     */
    public function listValues(array $groupNames = []): array
    {
        $values = $this->request->only([self::FILTER, self::CHAT, self::SEARCH, self::PAGE, ...$groupNames]);

        return array_filter($values);
    }

    /**
     * The link of the list narrowed to the chat, or the other group, with the key.
     */
    public function ofOwner(string $key): string
    {
        return $this->linkWith([
            self::CHAT => $key,
            self::PAGE => null,
        ]);
    }

    /**
     * The link of the list with the records of every chat.
     */
    public function withoutOwner(): string
    {
        return $this->linkWith([
            self::CHAT => null,
            self::PAGE => null,
        ]);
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
