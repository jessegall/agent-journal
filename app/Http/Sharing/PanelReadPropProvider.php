<?php

declare(strict_types=1);

namespace App\Http\Sharing;

use App\Bus\Contracts\CommandRefusal;
use App\Http\Data\LoaderReplyData;
use App\Notifications\Contracts\Refusals\FieldRefusal;
use Closure;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\OptionalProp;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Resource;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Gives each partial panel read its own optional prop path and validates its input when selected.
 */
final readonly class PanelReadPropProvider
{
    private string $requestId;

    public function __construct(private Request $request)
    {
        $this->requestId = $this->request->string('panelRead')->toString();
    }

    public function hasRequest(): bool
    {
        return Str::isUuid($this->requestId);
    }

    /**
     * @template TInput of Data|Dto
     *
     * @param  class-string<TInput>  $type
     * @param  Closure(TInput): (Data|resource)  $read
     * @return array<string, OptionalProp>
     */
    public function portion(string $type, Closure $read): array
    {
        $key = $this->requestId;

        return [$key => new OptionalProp(fn () => $this->replyOf($key, $type, $read))];
    }

    /**
     * @template TInput of Data|Dto
     *
     * @param  class-string<TInput>  $type
     * @param  Closure(TInput): (Data|resource)  $read
     */
    private function replyOf(string $key, string $type, Closure $read): LoaderReplyData
    {
        try {
            $input = $type::validateAndCreate($this->request->array('panelInput'));

            return LoaderReplyData::succeeded($key, $read($input));
        } catch (ValidationException $invalid) {
            $errors = array_map(fn (array $messages) => (string) reset($messages), $invalid->errors());

            return LoaderReplyData::invalid($key, $errors);
        } catch (FieldRefusal $refusal) {
            return LoaderReplyData::invalid($key, [$refusal->field() => $refusal->fieldError()]);
        } catch (CommandRefusal|ModelNotFoundException|NotFoundHttpException) {
            return LoaderReplyData::unavailable($key);
        }
    }
}
