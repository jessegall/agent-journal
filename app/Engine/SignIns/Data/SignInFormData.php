<?php

declare(strict_types=1);

namespace App\Engine\SignIns\Data;

use App\Casts\OptionCast;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\SignIns\Contracts\OutsideService;
use App\Http\Data\PageComponentData;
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
     * @param  string  $storeHref
     * @param  Option<PageComponentData>  $keyPicker  what a saved key is chosen with; none while nothing keeps them
     */
    public function __construct(
        #[DataCollectionOf(SignInFieldData::class)]
        public readonly array $fields,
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
        return new self($service->signInFields(), $storeHref, $keyPicker);
    }
}
