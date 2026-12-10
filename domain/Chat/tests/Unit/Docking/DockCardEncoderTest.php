<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Unit\Docking;

use App\Engine\Pages\Enums\Icon;
use App\Deprecated\Processes\Enums\Tone;
use Domain\Chat\Enums\ElementType;
use Domain\Chat\Exceptions\ElementMapInvalid;
use Domain\Chat\Support\Cards\DockCard;
use Domain\Chat\Support\Cards\DockHeader;
use Domain\Chat\Support\Cards\DockIdentity;
use Domain\Chat\Support\Cards\Stack;
use Domain\Chat\Support\Cards\StateLabel;
use Domain\Chat\Support\Cards\Subtitle;
use Domain\Chat\Support\Wire\CardEncoder;
use Domain\Chat\Support\Wire\DockNodeTypeWriter;
use Domain\Chat\Support\Wire\ElementMap;
use Domain\Chat\Tests\TestCase;

/**
 * A card goes on the wire through the one element map: each element as its literal type, and the TypeScript union is
 * written from the same map, so a element left out of it fails both.
 */
final class DockCardEncoderTest extends TestCase
{
    private const string EXAMPLE_MESSAGE = '{"version":1,"entryId":"P7","source":{"type":"message","id":"M4"},"accessibleName":"Sent message","header":{"title":"Sent message","value":"","icon":"speech","state":{"type":"state-label","key":"state","text":"Sent","tone":"good","mark":null},"details":[{"type":"subtitle","key":"exit","text":"Exit 0"}],"width":"fitted"},"open":null,"root":{"type":"stack","key":"root","children":[{"type":"subtitle","key":"status","text":"Ready"}]}}';

    public function test_the_design_example_card_is_written_as_its_message(): void
    {
        $sent = new StateLabel('state', 'Sent', Tone::Good);
        $header = new DockHeader('Sent message', Icon::Speech, $sent, [new Subtitle('exit', 'Exit 0')]);
        $card = DockCard::named($header, Stack::of('root', new Subtitle('status', 'Ready')));

        $encoded = $this->app->make(CardEncoder::class)->encode(
            $card,
            'P7',
            new DockIdentity('message', 'M4'),
        );

        $this->assertSame(self::EXAMPLE_MESSAGE, json_encode($encoded));
    }

    public function test_a_card_over_its_budget_keeps_only_its_header(): void
    {
        $lines = array_map(fn (int $index) => new Subtitle("line-{$index}", 'x'), range(1, DockCard::NODE_LIMIT));
        $card = DockCard::named(new DockHeader('Many', Icon::Plan), Stack::of('root', ...$lines));

        $encoded = $this->app->make(CardEncoder::class)->encode($card, 'P1', new DockIdentity('message', 'M1'));

        $this->assertSame('Many', $encoded->header['title']);
        $this->assertNull($encoded->root);
        $this->assertNull($encoded->open);
    }

    public function test_the_typescript_union_names_every_element(): void
    {
        $union = collect(new DockNodeTypeWriter(ElementMap::standard())->provide())
            ->first(fn ($transformed) => $transformed->getName() === 'DockNode');

        $this->assertNotNull($union);
        $this->assertCount(count(ElementType::cases()), ElementMap::standard()->descriptors());
    }

    public function test_a_map_that_leaves_a_element_out_is_refused(): void
    {
        $map = new ElementMap();
        $map->element(Stack::class, ElementType::Stack);

        $this->expectExceptionObject(ElementMapInvalid::unmappedType(ElementType::Inline->value));

        $map->assertEveryTypeMapped();
    }
}
