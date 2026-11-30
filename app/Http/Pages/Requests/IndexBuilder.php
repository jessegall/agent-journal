<?php

declare(strict_types=1);

namespace App\Http\Pages\Requests;

use App\Http\Components\Slot\SlotReference;
use App\Http\Components\Stack\Stack;
use App\Support\ClientDeclarations;
use App\Web\Creation\Contracts\ContextPageBuilder;
use App\Web\Creation\SurfaceContext;

final readonly class IndexBuilder implements ContextPageBuilder
{
    public const string PAGE = 'processes.command-requests';

    public function __construct(private ClientDeclarations $declarations) {}

    public function build(SurfaceContext $context): Index
    {
        $page = $this->declarations->page(self::PAGE);

        $body = Stack::from([
            'key' => 'review-body',
            'children' => array_map(
                fn ($slot) => SlotReference::forSlot($slot->path, $slot, $context->window),
                $page->page->componentSlots,
            ),
        ]);

        return Index::from(['key' => 'review', 'title' => $page->page->title, 'body' => $body]);
    }
}
