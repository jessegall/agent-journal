<?php

declare(strict_types=1);

namespace App\Terminals\Enums;

use App\Http\Components\Box\LayoutBox;
use App\Http\Components\Text\LayoutText;
use App\Http\Components\Slot\LayoutSlot;
use App\Http\Components\Collection\LayoutCollection;
use App\Http\Components\Notice\LayoutNotice;
use App\Http\Components\Action\LayoutAction;
use App\Http\Components\Field\LayoutField;
use App\Http\Components\Form\LayoutForm;
use App\Http\Components\Tabs\LayoutTabs;
use App\Http\Components\Body\LayoutBody;
use App\Http\Components\Native\LayoutNative;
use App\Http\Components\Menu\LayoutMenu;
use App\Http\Components\Progress\LayoutProgress;
use App\Http\Components\Dialog\LayoutDialog;
use App\Http\Components\Layout\LayoutPartData;

/**
 * The parts a declared layout may hold, as they cross the page wire, with what each accepts: its sizes and
 * styles, default first, and whether it holds children: box, text, collection, notice, action, field, form, tabs,
 * body, native, menu, progress and dialog.
 */
enum LayoutTag: string
{
    case Box = 'box';
    case Text = 'text';
    case Collection = 'collection';
    case Notice = 'notice';
    case Action = 'action';
    case Field = 'field';
    case Form = 'form';
    case Tabs = 'tabs';
    case Body = 'body';
    case Native = 'native';
    case Menu = 'menu';
    case Progress = 'progress';
    case Dialog = 'dialog';

    case Slot = 'slot';

    /** @return class-string<LayoutPartData> */
    public function component(): string
    {
        return match ($this) {
            self::Box => LayoutBox::class,
            self::Text => LayoutText::class,
            self::Collection => LayoutCollection::class,
            self::Notice => LayoutNotice::class,
            self::Action => LayoutAction::class,
            self::Field => LayoutField::class,
            self::Form => LayoutForm::class,
            self::Tabs => LayoutTabs::class,
            self::Body => LayoutBody::class,
            self::Native => LayoutNative::class,
            self::Menu => LayoutMenu::class,
            self::Progress => LayoutProgress::class,
            self::Dialog => LayoutDialog::class,
            self::Slot => LayoutSlot::class,
        };
    }

    /**
     * The sizes the part takes, the default first; none for a part that takes no size.
     *
     * @return list<string>
     */
    public function sizes(): array
    {
        return match ($this) {
            self::Box, self::Collection => [
                'normal',
                'compact',
            ],
            self::Text, self::Action => [
                'normal',
                'small',
                'large',
            ],
            self::Field => ['normal'],
            self::Notice, self::Form, self::Tabs, self::Body => [],
            self::Native, self::Menu, self::Progress, self::Dialog, self::Slot => [],
        };
    }

    /**
     * The styles the part takes, the default first.
     *
     * @return list<string>
     */
    public function styles(): array
    {
        return match ($this) {
            self::Box => [
                'stack',
                'row',
                'section',
                'card',
                'panel',
                'header',
                'group',
                'divider',
                'bullets',
                'split',
                'bar',
                'reader',
                'settings-page',
                'settings',
                'settings-group',
                'setting',
                'setting-block',
                'settings-footer',
                'page-head',
                'page',
                'page-list',
                'page-empty',
                'page-body',
                'full',
            ],
            self::Text => [
                'plain',
                'heading',
                'muted',
                'badge',
                'code',
                'keyHint',
                'paragraph',
                'time',
                'zoned-time',
                'chip',
                'icon',
                'driver',
                'service',
                'service-large',
                'bullet',
                'spoken',
            ],
            self::Collection => [
                'list',
                'facts',
                'choices',
            ],
            self::Notice => [
                'info',
                'success',
                'warning',
                'error',
                'empty',
                'first',
                'refusal',
                'skeleton',
                'stale',
                'callout',
                'status',
                'retry',
            ],
            self::Action => [
                'bordered',
                'ghost',
                'primary',
                'danger',
            ],
            self::Field => [
                'search',
                'text',
                'secret',
                'toggle',
                'area',
                'choice',
            ],
            self::Form => [
                'stack',
                'inline',
                'live',
            ],
            self::Tabs => ['tabs'],
            self::Body => ['prose'],
            self::Native => ['native'],
            self::Menu => ['dropdown'],
            self::Progress => [
                'meter',
                'counted',
                'share',
                'usage',
                'usage-row',
            ],
            self::Dialog => ['dialog'],
            self::Slot => ['slot'],
        };
    }

    /**
     * Whether a part of this tag and style holds child parts: a form, a tab set (its shown tab), a box and a callout
     * notice with its actions do, but a divider box does not.
     */
    public function holdsChildren(string $style): bool
    {
        return $this === self::Form
            || $this === self::Tabs
            || $this === self::Dialog
            || $this === self::Box && $style !== 'divider'
            || $this === self::Notice && $style === 'callout';
    }
}
