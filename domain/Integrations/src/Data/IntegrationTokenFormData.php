<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\ReaderLineData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What approving an account's reads lets the journal read, and the token field that proves it is the same account.
 */
#[TypeScript]
final class IntegrationTokenFormData extends JournalData
{
    /**
     * @param  string  $line
     * @param  list<ReaderLineData>  $reads  each read with its purpose
     * @param  string  $note
     * @param  string  $tokenLabel
     * @param  string  $tokenHint
     * @param  string  $submit
     * @param  string  $cancel
     * @param  string  $storeHref  the signed address the token is posted to
     */
    public function __construct(
        public readonly string $line,
        #[DataCollectionOf(ReaderLineData::class)]
        public readonly array $reads,
        public readonly string $note,
        public readonly string $tokenLabel,
        public readonly string $tokenHint,
        public readonly string $submit,
        public readonly string $cancel,
        public readonly string $storeHref,
    ) {}

    /**
     * The form of a token for the service: its reads with what each is for, the texts given, and Cancel.
     */
    public static function of(
        IntegrationManifestData $service,
        string $line,
        string $note,
        string $tokenLabel,
        string $tokenHint,
        string $submit,
        string $storeHref,
    ): self {
        return self::from([
            'line' => $line,
            'reads' => $service->readLines(),
            'note' => $note,
            'tokenLabel' => $tokenLabel,
            'tokenHint' => $tokenHint,
            'submit' => $submit,
            'cancel' => __('integrations.approve.cancel'),
            'storeHref' => $storeHref,
        ]);
    }
}
