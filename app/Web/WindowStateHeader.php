<?php

declare(strict_types=1);

namespace App\Web;

use App\Support\ClientDeclarations;
use App\Web\Data\WindowStateEntryData;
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

    private const array ID_FIELDS = ['session'];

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
            $windows[$entry->instance] = new WindowState($this->fields($entry->fields, $this->allowedFields($declaration)));
        }

        return new WindowVisitState($active, $windows);
    }

    private function declarationOf(string $instance): string
    {
        if (preg_match('/\A[a-z][a-z0-9.-]{0,95}\z/', $instance) !== 1 || ! $this->declarations->declares($instance)) {
            throw $this->invalid();
        }

        return $instance;
    }

    /** @return list<string> */
    private function allowedFields(string $declaration): array
    {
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

    private function invalid(): ValidationException
    {
        return ValidationException::withMessages(['window' => 'The visit contains invalid window state.']);
    }
}
