<?php

declare(strict_types=1);

namespace App\Http\Live;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * The event groups raised since the request began, by the names the live props listen for.
 */
final class RaisedGroupCollector
{
    /**
     * @var array<string, true>
     */
    private array $names = [];

    /**
     * @var Option<string>
     */
    public private(set) Option $actionId;

    public function __construct()
    {
        $this->actionId = new None();
    }

    /**
     * Notes the action of a page the request runs, by the id the browser gave it.
     */
    public function causedBy(string $actionId): void
    {
        $this->actionId = Option::fromValue($actionId);
    }

    /**
     * Ends the action once its response is made: what the request changes after that is not in the response.
     */
    public function settle(): void
    {
        $this->actionId = new None();
    }

    /**
     * Adds the names of the groups an event belongs to.
     *
     * @param  list<string>  $names
     */
    public function add(array $names): void
    {
        foreach ($names as $name) {
            $this->names[$name] = true;
        }
    }

    /**
     * Every name added so far, each once.
     *
     * @return list<string>
     */
    public function all(): array
    {
        return array_keys($this->names);
    }
}
