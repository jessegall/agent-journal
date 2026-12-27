<?php

declare(strict_types=1);

namespace App\Engine\SignIns\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use App\Engine\Options\Option;
use App\Engine\SignIns\Contracts\OutsideService;
use App\Engine\SignIns\Contracts\PastedKeyService;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\WithCastAndTransformer;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The form someone signs in to a service with.
 */
#[TypeScript]
final class SignInFormData extends JournalData
{
    /**
     * @param  list<SignInFieldData>  $fields
     * @param  list<SignInFieldData>  $pastedKeyFields  what is filled in with a key that was made at the service instead;
     *                                                  empty for a service that takes none
     * @param  string  $storeHref
     * @param  Option<PageComponentData>  $keyPicker  what a saved key is chosen with; none while nothing keeps them
     */
    public function __construct(
        #[DataCollectionOf(SignInFieldData::class)]
        public readonly array $fields,
        #[DataCollectionOf(SignInFieldData::class)]
        public readonly array $pastedKeyFields,
        public readonly string $storeHref,
        #[WithCastAndTransformer(OptionCast::class, PageComponentData::class)]
        public readonly Option $keyPicker,
    ) {}

    /**
     * The form of the service, sent to the address.
     *
     * @param  OutsideService  $service
     * @param  string  $storeHref
     * @param  Option<PageComponentData>  $keyPicker
     * @return self
     */
    public static function of(OutsideService $service, string $storeHref, Option $keyPicker): self
    {
        $pastedKeyFields = $service instanceof PastedKeyService ? $service->pastedKeyFields() : [];

        return new self($service->signInFields(), $pastedKeyFields, $storeHref, $keyPicker);
    }
}
