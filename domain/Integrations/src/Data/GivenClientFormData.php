<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The fields of the client a user made at the service, with the return address the service wants to know.
 */
#[TypeScript]
final class GivenClientFormData extends JournalData
{
    /**
     * @param  string  $clientLabel
     * @param  string  $secretLabel
     * @param  string  $scopesLabel
     * @param  string  $scopesHint
     * @param  string  $returnLabel
     * @param  string  $returnAddress
     */
    public function __construct(
        public readonly string $clientLabel,
        public readonly string $secretLabel,
        public readonly string $scopesLabel,
        public readonly string $scopesHint,
        public readonly string $returnLabel,
        public readonly string $returnAddress,
    ) {}

    /**
     * The form with the address the service sends the browser back to.
     */
    public static function returningTo(string $address): self
    {
        return self::from([
            'clientLabel' => __('integrations.given_client.client'),
            'secretLabel' => __('integrations.given_client.secret'),
            'scopesLabel' => __('integrations.given_client.scopes'),
            'scopesHint' => __('integrations.given_client.scopes_hint'),
            'returnLabel' => __('integrations.given_client.return'),
            'returnAddress' => $address,
        ]);
    }
}
