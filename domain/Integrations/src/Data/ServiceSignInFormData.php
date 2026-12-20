<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The form a service is signed in to with: its ways, the sign-in page of the service when it may have one, and going on
 * without a new sign-in when that is possible.
 */
#[TypeScript]
final class ServiceSignInFormData extends JournalData
{
    /**
     * @param  string  $line
     * @param  string  $wayLabel
     * @param  list<SignInWayData>  $ways
     * @param  string  $storeHref
     * @param  string  $submit
     * @param  string  $pageHref  where the browser is sent to that page
     * @param  Option<string>  $skipLabel  none when the service needs a new sign-in
     * @param  Option<string>  $pageLabel  none for a service without a sign-in page
     */
    public function __construct(
        public readonly string $line,
        public readonly string $wayLabel,
        #[DataCollectionOf(SignInWayData::class)]
        public readonly array $ways,
        public readonly string $storeHref,
        public readonly string $submit,
        public readonly string $pageHref,
        public readonly Option $skipLabel,
        public readonly Option $pageLabel,
    ) {}

    /**
     * The form of the draft.
     */
    public static function fromServiceDraft(ServiceDraftData $draft): self
    {
        $host = (string) parse_url($draft->destination(), PHP_URL_HOST);

        return self::from([
            'line' => __('integrations.service_sign_in.line', ['host' => $host]),
            'wayLabel' => __('integrations.service_sign_in.way'),
            'ways' => SignInWayData::collect($draft->reading->signIns),
            'storeHref' => route('integrations.services.sign-in', $draft->id),
            'submit' => __('integrations.service_sign_in.submit'),
            'pageHref' => route('integrations.services.remote-sign-in', $draft->id),
            ...self::skipOf($draft),
            ...self::pageOf($draft, $host),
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
