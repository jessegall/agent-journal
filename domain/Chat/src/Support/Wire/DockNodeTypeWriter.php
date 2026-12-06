<?php

declare(strict_types=1);

namespace Domain\Chat\Support\Wire;

use App\Http\Navigation\Enums\Icon;
use Domain\Chat\Enums\CardWidth;
use Spatie\TypeScriptTransformer\References\CustomReference;
use Spatie\TypeScriptTransformer\Transformed\Transformed;
use Spatie\TypeScriptTransformer\TransformedProviders\TransformedProvider;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptAlias;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptIdentifier;
use Spatie\TypeScriptTransformer\TypeScriptNodes\TypeScriptRaw;

/**
 * The TypeScript of the dock's wire, written from the element map: one node type per element, the DockNode union of them,
 * the link a card opens and the card envelope. Nobody writes these by hand.
 */
final readonly class DockNodeTypeWriter implements TransformedProvider
{
    public function __construct(private ElementMap $elements) {}

    public function provide(): array
    {
        $nodes = array_map(
            fn (ElementDescriptor $descriptor) => $this->alias($descriptor->nodeName(), $descriptor->typeScript()),
            $this->elements->descriptors(),
        );

        $descriptors = $this->elements->descriptors();
        $names = array_map(fn (ElementDescriptor $descriptor) => $descriptor->nodeName(), $descriptors);
        $union = implode(' | ', $names);
        $version = EncodedCard::VERSION;

        return [
            ...$nodes,
            $this->alias('DockNode', $union),
            $this->alias('DockLink', '{page: string; href: string}'),
            $this->alias('DockIcon', $this->iconUnion()),
            $this->alias('CardWidth', $this->widthUnion()),
            $this->alias(
                'DockHeader',
                '{title: string; value: string; icon: DockIcon; state: StateLabelNode | null; details: DockNode[]; width: CardWidth}',
            ),
            $this->alias(
                'DockCardEnvelope',
                "{version: {$version}; entryId: string; source: {type: string; id: string}; "
                .'accessibleName: string; header: DockHeader; open: DockLink | null; '
                .'root: DockNode | null}',
            ),
        ];
    }

    /**
     * Every icon a card header may name, as the literal values of the host's icons.
     */
    private function iconUnion(): string
    {
        $values = array_map(fn (Icon $icon) => "'{$icon->value}'", Icon::cases());

        return implode(' | ', $values);
    }

    /**
     * Every width a card's line may run, as the literal values of its cases.
     */
    private function widthUnion(): string
    {
        $values = array_map(fn (CardWidth $width) => "'{$width->value}'", CardWidth::cases());

        return implode(' | ', $values);
    }

    private function alias(string $name, string $script): Transformed
    {
        return new Transformed(
            new TypeScriptAlias(new TypeScriptIdentifier($name), new TypeScriptRaw($script)),
            new CustomReference('docking', $name),
            ['Docking'],
        );
    }
}
