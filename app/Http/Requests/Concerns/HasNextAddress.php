<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

/**
 * Reads the address a form goes on to once it is sent: a path of the journal the page that sent it names, such as the
 * next step of a setup or of a dialog.
 */
trait HasNextAddress
{
    /**
     * The name of the address in the form.
     */
    public const string NEXT = 'next';

    /**
     * What stands in the address for the id of the record the form makes.
     */
    public const string MADE_RECORD = ':record';

    /**
     * The address the form goes on to.
     */
    public function nextAddress(): string
    {
        return $this->string(self::NEXT)->toString();
    }

    /**
     * The address the form goes on to, with the id of the record it made in its place.
     */
    public function nextAddressFor(string $recordId): string
    {
        return str_replace(self::MADE_RECORD, $recordId, $this->nextAddress());
    }

    /**
     * The address is a path of the journal, never another site.
     *
     * @return array<string, list<string>>
     */
    protected static function nextAddressRules(): array
    {
        return [self::NEXT => ['required', 'string', 'starts_with:/', 'not_regex:#^//#', 'max:1000']];
    }
}
