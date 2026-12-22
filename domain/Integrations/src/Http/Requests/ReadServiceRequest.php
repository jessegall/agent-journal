<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Requests;

use App\Engine\Options\Option;
use App\Http\Requests\Concerns\ParsesOptionalInput;
use Domain\Integrations\Exceptions\ServiceDraftRefused;
use Domain\Integrations\Models\IntegrationAccount;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

/**
 * What a service is read from: a text or an address in the field, or a file.
 */
#[Scoped]
final class ReadServiceRequest extends FormRequest
{
    use ParsesOptionalInput;

    /**
     * One of the two is given, and the address of the service may be.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'spec' => ['nullable', 'string'],
            'files' => ['array', 'max:1'],
            'files.*' => ['file'],
            'address' => ['nullable', 'string', 'url:https', 'max:500', 'not_regex:/[?#{}]/'],
        ];
    }

    /**
     * The text or address in the field, or the text of the file.
     *
     * @return string
     *
     * @throws ServiceDraftRefused when neither is given, or both are
     */
    public function given(): string
    {
        $typed = Option::fromValue($this->string('spec')->trim()->toString());

        $file = Option::fromValue($this->file('files.0'))
            ->map(static fn (UploadedFile $upload): string => (string) $upload->get());

        if ($typed->isDefined() === $file->isDefined()) {
            throw ServiceDraftRefused::oneSource();
        }

        return $typed->orElse($file)->get();
    }

    /**
     * The address of the service itself, when its owner names it.
     *
     * @return Option<string>
     */
    public function address(): Option
    {
        return $this->optionalString('address')->map(rtrim(?, '/'));
    }

    /**
     * The account whose service is read anew; none for a new service.
     *
     * @return Option<IntegrationAccount>
     */
    public function replacedAccount(): Option
    {
        return Option::fromValue($this->route('integration'))->map(
            static fn (string $accountId): IntegrationAccount => IntegrationAccount::query()->findOrFail($accountId),
        );
    }
}
