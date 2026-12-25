<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\SignIns\Data\SignInFormData;
use App\Http\Data\PageComponentData;
use Domain\JournalLinks\Contracts\Tunnel;
use Domain\JournalLinks\Enums\TunnelStatus;
use Domain\JournalLinks\Models\JournalTunnel;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The sign-in a tunnel is opened with, for a page to show and change. Of its key only that there is one.
 */
#[TypeScript]
final class TunnelSignInData extends JournalData
{
    /**
     * @param  string  $service  the name of the service
     * @param  Option<string>  $whose  whose sign-in it is; none while nobody signed in
     * @param  Option<string>  $refusal  that the service no longer takes it
     * @param  SignInFormData  $form
     */
    public function __construct(
        public readonly string $service,
        public readonly Option $whose,
        public readonly Option $refusal,
        public readonly SignInFormData $form,
    ) {}

    /**
     * The sign-in to the service.
     *
     * @param  Tunnel  $service
     * @param  JournalTunnel  $tunnel
     * @param  Option<PageComponentData>  $picker
     * @return self
     */
    public static function to(Tunnel $service, JournalTunnel $tunnel, Option $picker): self
    {
        $name = $service->name();
        $isRefused = $tunnel->state->is(TunnelStatus::Refused);
        $storeHref = route('journal-tunnels.sign-in', $service->key());

        return new self(
            service: $name,
            whose: Option::when($tunnel->isSignedIn(), self::whoseIs($tunnel)),
            refusal: Option::when($isRefused, __('journal-links.tunnel.refused', ['service' => $name])),
            form: SignInFormData::of($service, $storeHref, $picker),
        );
    }

    /**
     * The user name with the server, or that somebody is signed in when the service gives neither.
     */
    private static function whoseIs(JournalTunnel $tunnel): string
    {
        $parts = [...$tunnel->username, ...$tunnel->server];

        if ($parts === []) {
            return __('journal-links.tunnel.signed_in');
        }

        return implode(' · ', $parts);
    }
}
