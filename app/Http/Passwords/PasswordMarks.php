<?php

declare(strict_types=1);

namespace App\Http\Passwords;

use App\Engine\Bus\Attributes\PasswordRequired;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use App\Http\Contracts\RequiresPassword;
use App\Http\Middleware\RequirePassword;
use App\Http\Support\EndpointRequestReader;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Routing\Route;

/**
 * Which routes, forms and commands are marked as needing the password.
 */
final readonly class PasswordMarks
{
    public function __construct(private ReflectorFactory $reflectors, private EndpointRequestReader $requests) {}

    /**
     * Whether the route needs the password, by its middleware or by the form request of its endpoint.
     */
    public function isForRoute(Route $route): bool
    {
        if (array_any($route->middleware(), RequirePassword::is(...))) {
            return true;
        }

        return $this->requests->requestOf($route)
            ->filter($this->isForForm(...))
            ->isDefined();
    }

    /**
     * The name of the action, from the form itself or from its mark.
     *
     * @param  FormRequest  $form
     * @return Option<string>
     */
    public function actionOf(FormRequest $form): Option
    {
        if ($form instanceof RequiresPassword) {
            return new Some($form->confirmedAction());
        }

        return $this->markOf($form::class)
            ->map(static fn (PasswordRequired $mark): string => $mark->confirmedAction());
    }

    /**
     * The mark of the class, or else of the nearest class it extends.
     *
     * @param  class-string  $class
     * @return Option<PasswordRequired>
     */
    public function markOf(string $class): Option
    {
        foreach ([$class, ...class_parents($class)] as $marked) {
            $mark = $this->reflectors->make($marked)->findAttribute(PasswordRequired::class);

            if ($mark->isDefined()) {
                return $mark;
            }
        }

        return new None();
    }

    /**
     * Whether the form request, or one it extends, is marked.
     *
     * @param  class-string<FormRequest>  $form
     * @return bool
     */
    private function isForForm(string $form): bool
    {
        return $this->reflectors->isSubclassOf($form, RequiresPassword::class) || $this->markOf($form)->isDefined();
    }
}
