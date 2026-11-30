<?php

declare(strict_types=1);

namespace App\Web;

use App\Support\ClientDeclarations;
use App\Web\Data\WindowStateEntryData;
use App\Web\Enums\PageDestination;
use App\Web\Values\WindowState;
use App\Web\Values\WindowVisitState;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use JsonException;
use Spatie\LaravelData\Exceptions\CannotCreateData;
use TypeError;

final readonly class WindowStateHeader
{
    public const string ACTIVE = 'X-Journal-Active-Window';

    public const string STATE = 'X-Journal-Window-State';

    private const int ENCODED_LIMIT = 4_096;

    private const int ENTRY_LIMIT = 8;

    private const int TEXT_LIMIT = 120;

    private const array ID_FIELDS = [
        'agent',
        'inbox',
        'session',
        'read',
        'agentId',
    ];

    public function __construct(private ClientDeclarations $declarations) {}

    public function read(Request $request): WindowVisitState
    {
        $active = $request->headers->get(self::ACTIVE);
        $encoded = $request->headers->get(self::STATE);

        if ($active !== null) {
            $this->declarationOf($active);
        }

        if ($encoded === null) {
            return new WindowVisitState($active, []);
        }

        if (strlen($encoded) > self::ENCODED_LIMIT || preg_match('/\A[A-Za-z0-9_-]+\z/', $encoded) !== 1) {
            throw $this->invalid();
        }

        $json = (string) base64_decode(strtr($encoded, '-_', '+/'), true);

        try {
            $entries = WindowStateEntryData::collect(json_decode($json, true, 8, JSON_THROW_ON_ERROR));
        } catch (JsonException|CannotCreateData|TypeError) {
            throw $this->invalid();
        }

        if (! is_array($entries) || ! array_is_list($entries) || count($entries) > self::ENTRY_LIMIT) {
            throw $this->invalid();
        }

        $windows = [];

        foreach ($entries as $entry) {
            if (isset($windows[$entry->instance])) {
                throw $this->invalid();
            }

            $declaration = $this->declarationOf($entry->instance);
            $fields = $this->fields($entry->fields, $this->allowedFields($declaration, $entry->fields));
            $slots = $this->slots($declaration, $entry->slots);
            $windows[$entry->instance] = new WindowState($fields, $slots);
        }

        return new WindowVisitState($active, $windows);
    }

    private function declarationOf(string $instance): string
    {
        if (preg_match('/\A([a-z][a-z0-9.-]{0,95})(?:~[a-f0-9]{12})?\z/', $instance, $matches) !== 1) {
            throw $this->invalid();
        }

        $declaration = $matches[1];

        if ($declaration !== 'inspector' && ! $this->declarations->declares($declaration)) {
            throw $this->invalid();
        }

        return $declaration;
    }

    /** @return list<string> */
    private function allowedFields(string $declaration, mixed $fields): array
    {
        if ($declaration === 'inspector') {
            if ($fields === []) {
                return [];
            }

            if (! is_array($fields) || ! is_string($fields['page'] ?? null)) {
                throw $this->invalid();
            }

            $page = $this->declarations->pageOrNone($fields['page'])->getOrElse(null);

            if ($page === null || $page->page->opensIn !== PageDestination::Inspector) {
                throw $this->invalid();
            }

            foreach ($page->path->parameters as $parameter) {
                $value = $fields[$parameter] ?? null;

                if (! is_string($value)
                    || (! Str::isUlid($value) && preg_match('/\A[1-9][0-9]{0,17}\z/', $value) !== 1)) {
                    throw $this->invalid();
                }
            }

            return [
                'page',
                ...$page->path->parameters,
                ...$page->page->windowFields,
            ];
        }

        return $this->declarations->page($declaration)->page->windowFields;
    }

    /**
     * @param  list<string>  $allowed
     * @return array<string, mixed>
     */
    private function fields(mixed $fields, array $allowed): array
    {
        if (! is_array($fields) || array_diff(array_keys($fields), $allowed) !== []) {
            throw $this->invalid();
        }

        foreach ($fields as $name => $value) {
            if (! $this->accepts($value)) {
                throw $this->invalid();
            }

            if (in_array($name, self::ID_FIELDS, true) && (! is_string($value) || ! Str::isUlid($value))) {
                throw $this->invalid();
            }
        }

        return $fields;
    }

    private function accepts(mixed $value): bool
    {
        if (is_array($value)) {
            return array_is_list($value) && array_all($value, $this->scalar(...));
        }

        return $this->scalar($value);
    }

    private function scalar(mixed $value): bool
    {
        return is_int($value) || (is_string($value) && mb_strlen($value) <= self::TEXT_LIMIT);
    }

    /** @return array<string, array<string, mixed>> */
    private function slots(string $declaration, mixed $entries): array
    {
        if ($entries === []) {
            return [];
        }

        if ($declaration === 'inspector' || ! is_array($entries) || ! array_is_list($entries)) {
            throw $this->invalid();
        }

        $slots = [];
        $declared = array_column($this->declarations->page($declaration)->page->componentSlots, null, 'path');

        foreach ($entries as $entry) {
            if (! is_array($entry) || array_diff(array_keys($entry), ['path', 'fields']) !== []
                || ! is_string($entry['path'] ?? null) || isset($slots[$entry['path']])) {
                throw $this->invalid();
            }

            $path = $entry['path'];
            $table = $declared[$path]->table ?? null;

            if ($table === null || ! $table->isPrivate) {
                throw $this->invalid();
            }

            $slots[$path] = $this->fields(
                $entry['fields'] ?? [],
                [$table->search, $table->status, $table->sort, $table->page],
            );
        }

        return $slots;
    }

    private function invalid(): ValidationException
    {
        return ValidationException::withMessages(['window' => 'The visit contains invalid window state.']);
    }
}
