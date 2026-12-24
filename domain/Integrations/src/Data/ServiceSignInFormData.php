<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The form a service is signed in to with: its ways, the sign-in page of the service when it may have one, and going on
 * without a new sign-in when that is possible.
 */
#[TypeScript]
final class ServiceSignInFormData extends JournalData
{
    /**
     * @param  string  $addressLabel
     * @param  string  $address
     * @param  string  $note  where the values go and who sees them
     * @param  string  $wayLabel
     * @param  list<SignInWayData>  $ways
     * @param  string  $storeHref
     * @param  string  $submit
     * @param  string  $pageHref  where the browser is sent to that page
     * @param  Option<string>  $skipLabel  none when the service needs a new sign-in
     * @param  Option<string>  $pageLabel  none for a service without a sign-in page
     * @param  Option<GivenClientFormData>  $givenClient  none when the page needs no client of the user's
     */
    public function __construct(
        public readonly string $addressLabel,
        public readonly string $address,
        public readonly string $note,
        public readonly string $wayLabel,
        #[DataCollectionOf(SignInWayData::class)]
        public readonly array $ways,
        public readonly string $storeHref,
        public readonly string $submit,
        public readonly string $pageHref,
        public readonly Option $skipLabel,
        public readonly Option $pageLabel,
        #[WithCastAndTransformer(OptionCast::class, GivenClientFormData::class)]
        public readonly Option $givenClient,
    ) {}

    /**
     * The form of the draft, with the address its sign-in page sends the browser back to.
     */
    public static function ofDraft(ServiceDraftData $draft, string $returnAddress): self
    {
        $host = (string) parse_url($draft->destination(), PHP_URL_HOST);

        return self::from([
            'addressLabel' => __('integrations.service_sign_in.address'),
            'address' => $draft->destination(),
            'note' => __('integrations.service_sign_in.note', ['host' => $host]),
            'wayLabel' => __('integrations.service_sign_in.way'),
            'ways' => SignInWayData::collect($draft->reading->signIns),
            'storeHref' => route('integrations.services.sign-in', $draft->id),
            'submit' => __('integrations.service_sign_in.submit'),
            'pageHref' => route('integrations.services.remote-sign-in', $draft->id),
            ...self::skipOf($draft),
            ...self::pageOf($draft, $host),
            'givenClient' => Option::when(
                $draft->reading->needsGivenClient,
                static fn (): GivenClientFormData => GivenClientFormData::returningTo($returnAddress),
            ),
        ]);
    }

    /**
     * Keep for a service that is signed in already, and going on without a sign-in for one with public actions.
     *
     * @param  ServiceDraftData  $draft
     * @return array<string, string>
     */
    private static function skipOf(ServiceDraftData $draft): array
    {
        if ($draft->isReplacement) {
            return ['skipLabel' => __('integrations.service_sign_in.keep')];
        }

        if ($draft->hasPublicActions()) {
            return ['skipLabel' => __('integrations.service_sign_in.without')];
        }

        return [];
    }

    /**
     * The button to the sign-in page of a remote server.
     *
     * @param  ServiceDraftData  $draft
     * @param  string  $host
     * @return array<string, string>
     */
    private static function pageOf(ServiceDraftData $draft, string $host): array
    {
        if ($draft->isRemoteServer()) {
            return ['pageLabel' => __('integrations.service_sign_in.page', ['host' => $host])];
        }

        return [];
    }
}
