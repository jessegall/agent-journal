<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Requests;

use App\Http\Requests\Concerns\HasNextAddress;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The start of the command way to connect a project: where the form goes on to, to show the command.
 */
final class StartLocalProjectRequest extends FormRequest
{
    use HasNextAddress;

    /**
     * The address to go on to is a path of the journal.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return self::nextAddressRules();
    }
}
