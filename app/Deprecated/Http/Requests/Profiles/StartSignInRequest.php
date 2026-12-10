<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Requests\Profiles;

use App\Deprecated\Accounts\Enums\SignInMethod;
use App\Deprecated\Drivers\Contracts\ContainerDriver;
use App\Deprecated\Drivers\Contracts\SignInProtocol;
use App\Deprecated\Drivers\DriverKey;
use App\Deprecated\Drivers\DriverService;
use Closure;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Validation\Rules\In;
use Illuminate\Validation\Validator;

/**
 * The owner starts signing in a new account of a driver, which is named once it proves who it is; the page's
 * Idempotency-Key header names the click, so a repeat answers the same attempt. A driver the journal does not know is
 * refused before any attempt.
 *
 * @deprecated
 */
#[Scoped]
final class StartSignInRequest extends FormRequest
{
    /**
     * @return array<string, list<string|Enum|In>>
     */
    public function rules(DriverService $drivers): array
    {
        return [
            'driver' => [
                'required',
                'string',
                Rule::in(array_map(fn (ContainerDriver $driver) => $driver->key(), $drivers->containerDrivers())),
            ],
            'method' => [
                'required',
                'string',
                Rule::enum(SignInMethod::class),
            ],
        ];
    }

    /**
     * A method the driver does not offer is refused with the request, before any sign-in; a driver or method already
     * refused is not judged again.
     *
     * @return list<Closure(Validator): void>
     */
    public function after(DriverService $drivers): array
    {
        return [fn (Validator $validator) => $this->validateSignIn($validator, $drivers)];
    }

    public function driver(): DriverKey
    {
        return DriverKey::fromString($this->string('driver')->toString());
    }

    public function signInMethod(): SignInMethod
    {
        return SignInMethod::from($this->string('method')->toString());
    }

    private function validateSignIn(Validator $validator, DriverService $drivers): void
    {
        $method = $this->enum('method', SignInMethod::class);

        if ($this->hasUnvalidatedDriverOrMethod($validator, $method)) {
            return;
        }

        $signInProtocols = $drivers->get($this->driver())->signInProtocols();

        $methods = array_map(
            fn (SignInProtocol $protocol) => $protocol->method(),
            $signInProtocols,
        );

        if (! $this->offersSignInMethod($method, $methods)) {
            $validator->errors()->add('method', 'This driver has no such sign-in method here.');
        }
    }

    /** @phpstan-assert-if-false !=null $method */
    private function hasUnvalidatedDriverOrMethod(
        Validator $validator,
        SignInMethod|null $method = null,
    ): bool {
        return $validator->errors()->hasAny(['driver', 'method']) || $method === null;
    }

    /** @param  array<array-key, mixed>  $methods */
    private function offersSignInMethod(SignInMethod $method, array $methods): bool
    {
        return in_array($method, $methods, true);
    }
}
