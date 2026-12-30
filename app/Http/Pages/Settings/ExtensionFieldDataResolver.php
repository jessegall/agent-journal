<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Extensions\Commands\FetchExtension\FetchExtensionCommand;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\ExtensionFieldData;
use App\Http\Pages\Contracts\PageResolver;
use Override;

/**
 * The field a link to an extension is pasted in.
 *
 * @implements PageResolver<ExtensionFieldData>
 */
final readonly class ExtensionFieldDataResolver implements PageResolver
{
    /**
     * The field with its words.
     */
    #[Override]
    public function resolve(): ExtensionFieldData
    {
        return ExtensionFieldData::from([
            'fetchUrl' => ReaderActionAddress::withoutRecord(FetchExtensionCommand::class, ReaderActionAddress::QUIET),
            'stopUrl' => route('settings.extensions.stop-look', absolute: false),
            'stopLabel' => __('core.pages.settings.extensions.stop'),
            'placeholder' => __('core.pages.settings.extensions.placeholder'),
            'fieldLabel' => __('core.pages.settings.extensions.field_label'),
            'reviewLabel' => __('core.pages.settings.extensions.review'),
            'againLabel' => __('core.pages.settings.extensions.try_again'),
            'likeLabel' => __('core.pages.settings.extensions.like'),
            'examples' => [
                'wren/ticket-board',
                'https://github.com/wren/ticket-board',
                'git@github.com:wren/ticket-board.git',
            ],
        ]);
    }
}
