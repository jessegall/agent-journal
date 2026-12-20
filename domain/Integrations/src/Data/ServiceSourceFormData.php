<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Integrations\Data\Builders\ServiceSourceFormDataBuilder;
use Domain\Integrations\Enums\IntegrationSource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The form a service is read with: a spec as a text, an address or a file, or the address of an MCP server.
 */
#[Buildable]
#[TypeScript]
final class ServiceSourceFormData extends JournalData
{
    use ServiceSourceFormDataBuilder;

    public function __construct(
        public readonly string $line,
        public readonly string $label,
        public readonly string $placeholder,
        public readonly bool $takesSpecification,
        public readonly string $fileLabel,
        public readonly string $addressLabel,
        public readonly string $addressHint,
        public readonly string $submit,
        public readonly string $cancel,
        public readonly string $readHref,
    ) {}

    /**
     * The form of the source, for a new service or for the account it replaces.
     *
     * @param  IntegrationSource  $source
     * @param  Option<string>  $accountId
     * @return self
     */
    public static function of(IntegrationSource $source, Option $accountId): self
    {
        $texts = "integrations.source.{$source->value}";

        $href = route('integrations.services.read', [
            'source' => $source->value,
            'integration' => $accountId->getOrElse(null),
        ]);

        return self::builder()
            ->line(__("{$texts}.line"))
            ->label(__("{$texts}.label"))
            ->placeholder(__("{$texts}.placeholder"))
            ->takesSpecification($source->is(IntegrationSource::OpenApi))
            ->fileLabel(__('integrations.source.file'))
            ->addressLabel(__('integrations.source.address'))
            ->addressHint(__('integrations.source.address_hint'))
            ->submit(__('integrations.source.submit'))
            ->cancel(__('integrations.approve.cancel'))
            ->readHref($href)
            ->build();
    }
}
