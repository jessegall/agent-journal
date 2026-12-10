<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Exceptions;

use App\Deprecated\Notifications\Contracts\Refusals\FieldRefusal;
use App\Deprecated\Sharing\Contracts\Refusals\CodedRefusal;
use App\Deprecated\States\Engine\Enums\RefusalCode;
use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * A notification cursor that is malformed or was issued for another scope.
 *
 * @deprecated
 */
final class NotificationCursorInvalid extends RuntimeException implements CodedRefusal, FieldRefusal
{
    public static function create(): self
    {
        return new self('This notification cursor is not valid for you.');
    }

    public function field(): string
    {
        return 'cursor';
    }

    public function fieldError(): string
    {
        return $this->getMessage();
    }

    public function refusalCode(): RefusalCode
    {
        return RefusalCode::InvalidInput;
    }

    /**
     * The cursor is the request's own input, so it is answered as that field's validation error, browser or not.
     */
    public function render(): JsonResponse
    {
        return new JsonResponse(
            ['message' => $this->getMessage(), 'errors' => [$this->field() => [$this->fieldError()]]],
            $this->refusalCode()->status(),
        );
    }
}
