<?php

declare(strict_types=1);

namespace App\Http\Requests\Web;

use App\Web\PageProps;
use App\Web\Values\WindowInstance;
use App\Web\Values\WindowVisitState;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Inertia\Support\Header;

/**
 * The query every declared page and Home share: the record open in the inspector (?inspect=<full page key> with the
 * record page's parameters), each window's own filters (window[<full page key>][...]) and the agent session chosen in
 * the conversation window. Each reader validates its own part with its own request class.
 */
final class DeclaredPageRequest extends FormRequest
{
    /**
     * The most copies of one window Home serves in one request.
     */
    public const int COPY_LIMIT = 8;

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The full key of the page open in the inspector, or an empty string when none is.
     */
    public function inspectedPage(): string
    {
        return $this->parameter('page');
    }

    /**
     * The fields the inspector hands the page it shows: its state without the key that names that page, so a page
     * whose own query has a page number never reads the key as one.
     *
     * @return array<string, mixed>
     */
    public function inspectedFields(): array
    {
        return array_diff_key($this->windowFields(PageProps::INSPECTOR), ['page' => true]);
    }

    public function parameter(string $name): string
    {
        $value = WindowVisitState::ofVisit($this)->stateFor('inspector')->fields[$name] ?? null;

        if (is_string($value)) {
            return $value;
        }

        return '';
    }

    public function asksFor(string $component, string $prop): bool
    {
        if ($this->header(Header::PARTIAL_COMPONENT) !== $component) {
            return false;
        }

        $only = array_map(trim(...), explode(',', (string) $this->header(Header::PARTIAL_ONLY)));
        $except = array_map(trim(...), explode(',', (string) $this->header(Header::PARTIAL_EXCEPT)));

        return array_any($only, fn (string $path) => $path === $prop || str_starts_with($path, "{$prop}."))
            && ! in_array($prop, $except, true);
    }

    public function selectsProp(string $component, string $prop): bool
    {
        if (! $this->isPartialFor($component)) {
            return false;
        }

        $except = array_map(trim(...), explode(',', (string) $this->header(Header::PARTIAL_EXCEPT)));

        return ! in_array($prop, $except, true)
            && (! $this->headers->has(Header::PARTIAL_ONLY) || $this->asksFor($component, $prop));
    }

    public function isPartialFor(string $component): bool
    {
        return $this->header(Header::PARTIAL_COMPONENT) === $component;
    }

    /**
     * The ids of the copies of a window whose props this partial visit asks for by name, <prop>__<copy id>, at most
     * COPY_LIMIT of them; an id is only an address, read as twelve hexadecimal characters.
     *
     * @return list<string>
     */
    public function copiesAskedFor(string $propName): array
    {
        $copies = [];

        foreach (explode(',', (string) $this->header(Header::PARTIAL_ONLY)) as $asked) {
            $prop = explode('.', trim($asked), 2)[0];

            if (preg_match('/^'.preg_quote($propName, '/').'__([a-f0-9]{12})$/', $prop, $match) === 1) {
                $copies[] = $match[1];
            }
        }

        return array_slice(array_values(array_unique($copies)), 0, self::COPY_LIMIT);
    }

    /**
     * The validated header state for one window.
     *
     * @return array<string, mixed>
     */
    public function windowFields(string $key): array
    {
        return WindowVisitState::ofVisit($this)->stateFor($key)->fields;
    }

    /** @param array<string, mixed> $query */
    public function visit(array $query, Route|null $route = null): Request
    {
        $visit = Request::createFrom($this);
        $visit->query->replace($query);

        if ($route !== null) {
            $visit->setRouteResolver(fn () => $route);
        }

        return $visit;
    }

    public function windowVisit(WindowInstance $window): Request
    {
        $visit = $this->visit($this->windowFields($window->name()));
        $window->attachTo($visit);

        return $visit;
    }

    /**
     * The values of the address's query a page declares as its own fields, such as a plan page's tab.
     *
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    public function declaredQuery(array $fields): array
    {
        return array_intersect_key($this->query->all(), array_flip($fields));
    }

    /**
     * The whole query, as a page of its own hands it to its reader.
     *
     * @return array<string, mixed>
     */
    public function plainQuery(): array
    {
        return array_diff_key($this->query->all(), array_flip(['agent', 'inbox', 'read', 'dock', 'session', 'tab']));
    }

    /**
     * The agent session chosen in the window, or in the window the visit has active, as a decimal string; an empty
     * string when none is.
     */
    public function chosenSession(WindowInstance|null $instance = null): string
    {
        $key = $instance?->name() ?? WindowVisitState::ofVisit($this)->active;

        if ($key === null) {
            return '';
        }

        $session = $this->windowFields($key)['session'] ?? null;

        if (is_string($session)) {
            return $session;
        }

        return '';
    }
}
