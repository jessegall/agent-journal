<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Access\Dtos\InboxMemberAuthority;
use App\Actors\Contracts\CurrentActor;
use App\Bus\Contracts\CommandRefusal;
use App\Http\Data\LoaderReplyData;
use App\Http\Dtos\LoaderInput;
use App\Http\Exceptions\LoaderInputUnreadable;
use App\Http\Navigation\Contracts\ClientOwnerAvailability;
use App\Http\Navigation\VisibilityCheckRunner;
use App\Inboxes\Contracts\InboxMemberRoutes;
use App\Notifications\Contracts\Refusals\FieldRefusal;
use App\Support\ClientDeclarations;
use App\Support\Declarations\RegisteredLoader;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Resource;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * The answer to the loader call a partial reload names in its X-Journal-Loader header, as a shared prop: under the
 * loader's own prop, under loaderFailure for invalid input, or unavailable to the viewer, the same whatever the reason.
 * The checks before the reader run no query of it.
 */
final readonly class LoaderProps
{
    public const string HEADER = 'X-Journal-Loader';

    public const string FAILURE = 'loaderFailure';

    public function __construct(
        private ClientDeclarations $declarations,
        private ClientOwnerAvailability $owners,
        private CurrentActor $actors,
        private InboxMemberRoutes $memberRoutes,
        private VisibilityCheckRunner $visibility,
        private Container $container,
    ) {}

    /**
     * Whether the request is a loader call, which every response to is kept out of caches.
     */
    public static function isCall(Request $request): bool
    {
        return $request->headers->has(self::HEADER);
    }

    /**
     * @return array<string, LoaderReplyData>
     *
     * @throws LoaderInputUnreadable when the call's input header cannot be read
     */
    public function of(Request $request): array
    {
        if (! self::isCall($request)) {
            return [];
        }

        $call = LoaderInput::fromHeader((string) $request->headers->get(LoaderInput::HEADER));

        $loader = $this->declarations
            ->loader((string) $request->headers->get(self::HEADER))
            ->filter(fn (RegisteredLoader $loader) => $this->isOpen($request, $loader));

        if ($loader->isEmpty()) {
            return [self::FAILURE => LoaderReplyData::unavailable($call->token)];
        }

        return $this->reply($loader->get(), $call);
    }

    /**
     * Whether the viewer may call the loader: its owner is on, someone is signed in, an inbox member only on a key
     * opened to members, and the viewer passes its check.
     */
    private function isOpen(Request $request, RegisteredLoader $loader): bool
    {
        return $this->owners->isAvailable($loader->owner)
            && $this->actors->hasActor()
            && $this->isAdmittedMember($loader)
            && $this->isOnLoaderPage($request, $loader)
            && $this->visibility->allow(array_filter([$loader->visibility]));
    }

    /**
     * Whether an inbox member, who sees only keys opened to members, may call this one; anyone else may.
     */
    private function isAdmittedMember(RegisteredLoader $loader): bool
    {
        if (! $this->actors->authority() instanceof InboxMemberAuthority) {
            return true;
        }

        return $this->memberRoutes->admits($loader->key);
    }

    /**
     * Whether the request comes from a page the loader is kept to; a loader kept to none answers every page.
     */
    private function isOnLoaderPage(Request $request, RegisteredLoader $loader): bool
    {
        if ($loader->pageRoutes === []) {
            return true;
        }

        return $request->routeIs(...$loader->pageRoutes);
    }

    /**
     * @return array<string, LoaderReplyData>
     */
    private function reply(RegisteredLoader $loader, LoaderInput $call): array
    {
        try {
            $input = $loader->inputClass::validateAndCreate($call->input);
        } catch (ValidationException $invalid) {
            $errors = array_map(fn (array $messages) => (string) reset($messages), $invalid->errors());

            return $this->invalidReply($call, $errors);
        }

        try {
            $value = $this->read($loader, $input);
        } catch (FieldRefusal $refusal) {
            $errors = [$refusal->field() => $refusal->fieldError()];

            return $this->invalidReply($call, $errors);
        } catch (CommandRefusal|ModelNotFoundException|NotFoundHttpException) {
            return [self::FAILURE => LoaderReplyData::unavailable($call->token)];
        }

        return [$loader->replyKey => LoaderReplyData::succeeded($call->token, $value)];
    }

    /**
     * @param  array<string, string>  $errors
     * @return array<string, LoaderReplyData>
     */
    private function invalidReply(LoaderInput $call, array $errors): array
    {
        return [self::FAILURE => LoaderReplyData::invalid($call->token, $errors)];
    }

    private function read(RegisteredLoader $loader, Data|Dto $input): Data|Resource
    {
        return $this->container->make($loader->reader)($input);
    }
}
