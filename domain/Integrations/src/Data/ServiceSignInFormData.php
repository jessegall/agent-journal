<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageComponentData;
use Domain\Integrations\Commands\RefuseIntegrationProposal\RefuseIntegrationProposalCommand;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\LinkedKeyReader;
use Illuminate\Container\Container;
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
     * @param  Option<ReplacedTextData>  $address  none for a server, whose sign-in page names it
     * @param  string  $note  where the values go and who sees them
     * @param  string  $wayLabel
     * @param  list<SignInWayData>  $ways
     * @param  string  $storeHref
     * @param  string  $submit
     * @param  string  $pageHref  where the browser is sent to that page
     * @param  Option<string>  $skipLabel  none when the service needs a new sign-in
     * @param  Option<string>  $cancelLabel  closes the form; only when signing in is all it does
     * @param  Option<string>  $refuseHref  where the change of an agent is refused; none for any other service
     * @param  Option<string>  $pageLabel  none for a service without a sign-in page
     * @param  Option<PageComponentData>  $keyPicker  what a saved key is chosen with; none while nothing keeps them
     * @param  Option<GivenClientFormData>  $givenClient  none when the page needs no client of the user's
     */
    public function __construct(
        public readonly string $addressLabel,
        #[WithCastAndTransformer(OptionCast::class, ReplacedTextData::class)]
        public readonly Option $address,
        public readonly string $note,
        public readonly string $wayLabel,
        #[DataCollectionOf(SignInWayData::class)]
        public readonly array $ways,
        public readonly string $storeHref,
        public readonly string $submit,
        public readonly string $pageHref,
        public readonly Option $skipLabel,
        public readonly Option $cancelLabel,
        public readonly Option $refuseHref,
        public readonly Option $pageLabel,
        #[WithCastAndTransformer(OptionCast::class, PageComponentData::class)]
        public readonly Option $keyPicker,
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
            'address' => Option::when(
                ! $draft->isRemoteServer(),
                static fn (): ReplacedTextData => self::addressOf($draft),
            ),
            'note' => __('integrations.service_sign_in.note', ['host' => $host]),
            'wayLabel' => __('integrations.service_sign_in.way'),
            'ways' => array_map(
                $draft->isRemoteServer() ? SignInWayData::besidePage(...) : SignInWayData::fromSignInChoice(...),
                $draft->reading->signIns,
            ),
            'storeHref' => route('integrations.services.sign-in', $draft->id),
            'submit' => __('integrations.service_sign_in.'.($draft->isSignInOnly ? 'sign_in' : 'submit')),
            'pageHref' => route('integrations.services.remote-sign-in', $draft->id),
            ...self::skipOf($draft),
            ...self::pageOf($draft, $host),
            'keyPicker' => Container::getInstance()->make(LinkedKeyReader::class)->picker(),
            'givenClient' => Option::when(
                $draft->reading->needsGivenClient,
                static fn (): GivenClientFormData => GivenClientFormData::returningTo($returnAddress),
            ),
        ]);
    }

    /**
     * Where the values go, beside the address the integration has when a change gives it another.
     */
    private static function addressOf(ServiceDraftData $draft): ReplacedTextData
    {
        $address = $draft->destination();

        if (! $draft->isChange()) {
            return ReplacedTextData::between($address, $address);
        }

        $account = IntegrationAccount::query()->findOrFail($draft->accountId);

        return ReplacedTextData::between($account->describedAddress(), $address);
    }

    /**
     * Refusing the change of an agent, closing the form when it only signs in again, keeping the sign-in of a service that
     * has one, or going on without one when some actions are public; nothing for a version that needs its key again.
     *
     * @param  ServiceDraftData  $draft
     * @return array<string, string>
     */
    private static function skipOf(ServiceDraftData $draft): array
    {
        if ($draft->isChange()) {
            $proposalId = $draft->proposalId->get();

            return ['refuseHref' => ReaderActionAddress::of(RefuseIntegrationProposalCommand::class, $proposalId)];
        }

        if ($draft->isSignInOnly) {
            return ['cancelLabel' => __('integrations.service_sign_in.cancel')];
        }

        if ($draft->restoredNumber->isDefined()) {
            return [];
        }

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
