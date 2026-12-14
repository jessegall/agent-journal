<?php

declare(strict_types=1);

namespace App\Http\Attributes;

use App\Engine\Domains\RootModel;
use App\Http\Pages\Contracts\ReadableRecord;
use App\Http\Requests\RecordRequest;
use App\Http\Support\ReaderDecorator;
use Attribute;
use Illuminate\Container\Container;
use Override;
use Spatie\LaravelData\Attributes\InjectsPropertyValue;
use Spatie\LaravelData\Support\Creation\CreationContext;
use Spatie\LaravelData\Support\DataProperty;

/**
 * Fills a page's reader with the record its request names, as the record shows itself in the record reader.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final readonly class RecordReader implements InjectsPropertyValue
{
    /**
     * @param  class-string<RecordRequest>  $request
     */
    public function __construct(public string $request) {}

    /**
     * The reader of the record the page's request names.
     *
     * @param  DataProperty  $dataProperty
     * @param  mixed  $payload
     * @param  array<string, mixed>  $properties
     * @param  CreationContext<*>  $creationContext
     * @return mixed
     */
    #[Override]
    public function resolve(
        DataProperty $dataProperty,
        mixed $payload,
        array $properties,
        CreationContext $creationContext,
    ): mixed {
        $request = Container::getInstance()->make($this->request);

        /**
         * @var ReadableRecord&RootModel $record
         */
        $record = $request->record();
        $reader = $record->toRecordReader();

        return Container::getInstance()->make(ReaderDecorator::class)->applyTo($reader, $record);
    }

    /**
     * A value in the payload never replaces the record's reader.
     */
    #[Override]
    public function shouldBeReplacedWhenPresentInPayload(): bool
    {
        return true;
    }
}
