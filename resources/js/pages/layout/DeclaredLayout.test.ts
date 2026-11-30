// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { router } from '@inertiajs/vue3';
import { defineComponent, h } from 'vue';
import { describe, expect, it, vi } from 'vitest';
import { provideHostProp } from '@/framework/hostProp';
import RecipePage from '@/components/Page/RecipePage.vue';
import type { LayoutPartData } from '@/generated/types/core';

// A visit's page as the shell gives it: the list identity reads its address and its viewer.
vi.mock('@inertiajs/vue3', async (actual) => ({
    ...(await actual<typeof import('@inertiajs/vue3')>()),
    usePage: () => ({ props: { viewer: { id: 'owner' } }, url: '/' }),
}));

function part(
    fields: Partial<LayoutPartData> &
        Pick<LayoutPartData, 'tag' | 'key' | 'style' | 'renderer'>,
): LayoutPartData {
    return {
        size: null,
        text: null,
        detail: null,
        rows: [],
        children: [],
        tabs: [],
        ...fields,
    };
}

describe('a declared layout', () => {
    it('draws a heading, facts as term and value pairs, and an error notice as an alert', () => {
        const view = mount(RecipePage, {
            props: {
                node: {
                    key: 'recipe',
                    title: '',
                    renderer: 'core:components/Page/RecipePage',
                    root: part({
                        tag: 'box', renderer: 'core:components/Box/LayoutBox',
                        key: 'root',
                        style: 'stack',
                        children: [
                            part({
                                tag: 'text', renderer: 'core:components/Text/LayoutText',
                                key: 'title',
                                style: 'heading',
                                text: 'Shelf',
                            }),
                            part({
                                tag: 'collection', renderer: 'core:components/Collection/LayoutCollection',
                                key: 'facts',
                                style: 'facts',
                                rows: [
                                    {
                                        key: 'count',
                                        label: 'Books',
                                        value: '2',
                                        query: {},
                                        isCurrent: false,
                                    hasColumns: false,
                                    },
                                ],
                            }),
                            part({
                                tag: 'notice', renderer: 'core:components/Notice/LayoutNotice',
                                key: 'failed',
                                style: 'error',
                                text: 'Not read',
                            }),
                        ],
                    }),
                },
            },
        });

        expect(view.find('h2').text()).toBe('Shelf');
        expect(view.find('dt').text()).toBe('Books');
        expect(view.find('dd').text()).toBe('2');
        expect(view.find('[role="alert"]').text()).toContain('Not read');
    });

    it('names why an action cannot run, keeps an action to its own window query pressable, and tones a badge', () => {
        const view = mount(RecipePage, {
            props: {
                node: {
                    key: 'recipe',
                    title: '',
                    renderer: 'core:components/Page/RecipePage',
                    root: part({
                        tag: 'box', renderer: 'core:components/Box/LayoutBox',
                        key: 'root',
                        style: 'stack',
                        children: [
                            part({
                                tag: 'action', renderer: 'core:components/Action/LayoutAction',
                                key: 'approve',
                                style: 'primary',
                                size: 'normal',
                                text: 'Approve',
                                action: {
                                    query: {},
                                    reason: 'Only the owner approves',
                                    submits: false,
                                },
                            }),
                            part({
                                tag: 'action', renderer: 'core:components/Action/LayoutAction',
                                key: 'next',
                                style: 'bordered',
                                size: 'normal',
                                text: 'Next page',
                                action: {
                                    query: { cursor: 'abc' },
                                    submits: false,
                                },
                            }),
                            part({
                                tag: 'text', renderer: 'core:components/Text/LayoutText',
                                key: 'state',
                                style: 'badge',
                                text: 'Open',
                                tone: 'good',
                            }),
                        ],
                    }),
                },
            },
            global: {
                stubs: {
                    Link: {
                        props: ['href'],
                        template: '<a :href="href"><slot /></a>',
                    },
                },
            },
        });

        const disabled = view.find('button[disabled]');
        const reasonId = disabled.attributes('aria-describedby');
        expect(disabled.text()).toBe('Approve');
        expect(view.find(`#${reasonId}`).text()).toBe(
            'Only the owner approves',
        );
        const next = view.findAll('button').find((button) => button.text() === 'Next page');
        expect(next?.attributes('disabled')).toBeUndefined();
        expect(view.text()).toContain('Open');
    });

    it('sends a form with its fixed values and typed field, asking only for its own window prop', async () => {
        const visit = vi
            .spyOn(router, 'visit')
            .mockImplementation(() => undefined);
        const view = mount(
            defineComponent({
                setup() {
                    provideHostProp('window_documents_report');

                    return () =>
                        h(RecipePage, {
                            node: {
                                key: 'recipe',
                                title: '',
                                renderer: 'core:components/Page/RecipePage',
                                root: part({
                                    tag: 'form', renderer: 'core:components/Form/LayoutForm',
                                    key: 'settle',
                                    style: 'inline',
                                    form: {
                                        method: 'POST',
                                        href: '/documents/reports/42/settle',
                                        fixed: { revision: 1 },
                                        isKeyed: false, holdsSeen: false,
                                    },
                                    children: [
                                        part({
                                            tag: 'field', renderer: 'core:components/Field/LayoutField',
                                            key: 'reason',
                                            style: 'text',
                                            size: 'normal',
                                            text: 'Reason',
                                            field: {
                                                name: 'reason',
                                                value: '',
                                                clears: [],
                                                options: [],
                                                optionLabels: [],
                                            },
                                        }),
                                        part({
                                            tag: 'action', renderer: 'core:components/Action/LayoutAction',
                                            key: 'save',
                                            style: 'primary',
                                            size: 'normal',
                                            text: 'Settle',
                                            action: {
                                                query: {},
                                                submits: true,
                                            },
                                        }),
                                    ],
                                }),
                            },
                        });
                },
            }),
            { attachTo: document.body },
        );

        await view.find('input').setValue('Reviewed');
        await view.find('form').trigger('submit');

        const [href, options] = visit.mock.calls[0];
        expect(String(href)).toContain('/documents/reports/42/settle');
        expect(options).toMatchObject({
            method: 'post',
            data: { revision: 1, reason: 'Reviewed' },
            only: ['window_documents_report'],
            preserveState: true,
        });

        // The first send has started: a second press while it runs sends nothing.
        (options as { onStart?: (visit: unknown) => void }).onStart?.({});
        await view.find('form').trigger('submit');
        expect(visit).toHaveBeenCalledTimes(1);
        view.unmount();
        visit.mockRestore();
    });

    it('moves between tabs by arrow and chooses one by its own tab key, asking only for its window prop', async () => {
        const reload = vi
            .spyOn(router, 'reload')
            .mockImplementation(() => undefined);
        const view = mount(
            defineComponent({
                setup() {
                    provideHostProp('window_handbook_entry');

                    return () =>
                        h(RecipePage, {
                            node: {
                                key: 'recipe',
                                title: '',
                                renderer: 'core:components/Page/RecipePage',
                                root: part({
                                    tag: 'tabs', renderer: 'core:components/Tabs/LayoutTabs',
                                    key: 'tabs',
                                    style: 'tabs',
                                    tabs: [
                                        {
                                            key: 'text',
                                            label: 'Text',
                                            isChosen: true,
                                        },
                                        {
                                            key: 'references',
                                            label: 'References',
                                            isChosen: false,
                                        },
                                    ],
                                    children: [
                                        part({
                                            tag: 'body', renderer: 'core:components/Body/LayoutBody',
                                            key: 'text',
                                            style: 'prose',
                                            body: { html: '<p>Entry text</p>' },
                                        }),
                                    ],
                                }),
                            },
                        });
                },
            }),
            { attachTo: document.body },
        );
        const tabs = view.findAll('[role="tab"]');

        expect(tabs.map((tab) => tab.attributes('tabindex'))).toEqual([
            '0',
            '-1',
        ]);
        expect(tabs[0].attributes('aria-selected')).toBe('true');
        expect(view.find('[role="tabpanel"]').html()).toContain('Entry text');

        await tabs[0].trigger('keydown', { key: 'ArrowRight' });
        expect(document.activeElement).toBe(tabs[1].element);

        await tabs[1].trigger('click');
        expect(reload.mock.calls[0][0]).toMatchObject({
            only: ['window_handbook_entry'],
            data: { tab: 'references' },
        });
        view.unmount();
        reload.mockRestore();
    });

    it('adds the rows a Show more reads to the rows shown, and keeps them when the read fails', async () => {
        const reload = vi
            .spyOn(router, 'reload')
            .mockImplementation(() => undefined);
        const row = (key: string) => ({
            key,
            label: key,
            value: '',
            query: {},
            isCurrent: false,
            hasColumns: false,
        });
        const layout = (rows: string[], more: boolean) => {
            const children = [
                part({
                    tag: 'collection', renderer: 'core:components/Collection/LayoutCollection',
                    key: 'rows',
                    style: 'list',
                    rows: rows.map(row),
                }),
            ];

            if (more) {
                children.push(
                    part({
                        tag: 'action', renderer: 'core:components/Action/LayoutAction',
                        key: 'more',
                        style: 'bordered',
                        size: 'normal',
                        text: 'Show more',
                        action: {
                            query: { after: 'b' },
                            submits: false,
                            appendTo: 'rows',
                        },
                    }),
                );
            }

            return { renderer: 'core:components/Page/RecipePage' as const, key: 'recipe', title: '', root: part({ tag: 'box', renderer: 'core:components/Box/LayoutBox', key: 'root', style: 'stack', children }) };
        };
        const view = mount(RecipePage, {
            props: { node: layout(['a', 'b'], true) },
        });

        await view.find('button').trigger('click');
        const [options] = reload.mock.calls[0];
        expect(options).toMatchObject({ only: ['page'], data: { after: 'b' } });

        options?.onNetworkError?.(new Error('offline') as never);
        options?.onFinish?.({} as never);
        await view.vm.$nextTick();
        expect(view.findAll('li')).toHaveLength(2);
        expect(view.find('[role="alert"]').exists()).toBe(true);

        await view.find('button').trigger('click');
        await view.setProps({ node: layout(['b', 'c', 'c', 'd'], true) });
        reload.mock.calls[1][0]?.onFinish?.({} as never);
        await view.vm.$nextTick();
        expect(view.findAll('li').map((item) => item.text())).toEqual([
            'a',
            'b',
            'c',
            'd',
        ]);
        await view.find('button').trigger('click');
        await view.setProps({ node: layout([], false) });
        reload.mock.calls[2][0]?.onFinish?.({} as never);
        expect(view.findAll('li').map((item) => item.text())).toEqual(['a', 'b', 'c', 'd']);
        view.unmount();
        reload.mockRestore();
    });

    it('draws placeholder rows under one busy line, and a stale notice that reads only its own prop again', async () => {
        const reload = vi
            .spyOn(router, 'reload')
            .mockImplementation(() => undefined);
        const view = mount(RecipePage, {
            props: {
                node: {
                    key: 'recipe',
                    title: '',
                    renderer: 'core:components/Page/RecipePage',
                    root: part({
                        tag: 'box', renderer: 'core:components/Box/LayoutBox',
                        key: 'root',
                        style: 'stack',
                        children: [
                            part({
                                tag: 'notice', renderer: 'core:components/Notice/LayoutNotice',
                                key: 'loading',
                                style: 'skeleton',
                                text: 'Loading tasks',
                                placeholders: 4,
                            }),
                            part({
                                tag: 'notice', renderer: 'core:components/Notice/LayoutNotice',
                                key: 'stale',
                                style: 'stale',
                                text: 'Offline',
                            }),
                        ],
                    }),
                },
            },
        });

        expect(view.find('[aria-busy="true"]').exists()).toBe(true);
        expect(view.findAll('[aria-hidden="true"]')).toHaveLength(4);
        expect(view.find('[role="status"]').text()).toBe('Loading tasks');

        await view.findAll('button').at(-1)?.trigger('click');
        expect(reload).toHaveBeenCalledWith({ only: ['page'] });
        view.unmount();
        reload.mockRestore();
    });

    it('draws a measured reading as a fluid meter that speaks its value, maximum and label, or as a counted progress', () => {
        const view = mount(RecipePage, {
            props: {
                node: {
                    key: 'recipe',
                    title: '',
                    renderer: 'core:components/Page/RecipePage',
                    root: part({
                        tag: 'box', renderer: 'core:components/Box/LayoutBox',
                        key: 'root',
                        style: 'stack',
                        children: [
                            part({
                                tag: 'progress', renderer: 'core:components/Progress/LayoutProgress',
                                key: 'week',
                                style: 'meter',
                                progress: { value: 72, max: 100, label: 'Weekly allowance', unit: 'percent' },
                            }),
                            part({
                                tag: 'progress', renderer: 'core:components/Progress/LayoutProgress',
                                key: 'tasks',
                                style: 'counted',
                                progress: { value: 3, max: 8, label: 'Plan 4', unit: 'tasks' },
                            }),
                        ],
                    }),
                },
            },
        });
        const meter = view.get('[role="meter"]');

        expect(meter.attributes('aria-valuenow')).toBe('72');
        expect(meter.attributes('aria-valuemax')).toBe('100');
        expect(meter.attributes('aria-label')).toBe('Weekly allowance');
        expect(meter.attributes('aria-valuetext')).toBe('72 of 100 percent');
        expect(meter.classes()).toContain('max-w-55');
        expect(view.get('[role="progressbar"]').attributes('aria-valuenow')).toBe('3');
    });

    it('draws an allowance in use as its meter with the percent used, or in a row as the meter alone', () => {
        const view = mount(RecipePage, {
            props: {
                node: {
                    key: 'recipe',
                    title: '',
                    renderer: 'core:components/Page/RecipePage',
                    root: part({
                        tag: 'box', renderer: 'core:components/Box/LayoutBox',
                        key: 'root',
                        style: 'stack',
                        children: [
                            part({
                                tag: 'progress', renderer: 'core:components/Progress/LayoutProgress',
                                key: 'week',
                                style: 'usage',
                                progress: { value: 72, max: 100, label: 'This week used', unit: 'percent' },
                            }),
                            part({
                                tag: 'progress', renderer: 'core:components/Progress/LayoutProgress',
                                key: 'row',
                                style: 'usage-row',
                                detail: 'This week 72% used',
                                progress: { value: 40, max: 100, label: 'Usage', unit: 'percent' },
                            }),
                        ],
                    }),
                },
            },
        });
        const meters = view.findAll('[role="meter"]');

        expect(view.text()).toContain('72% used');
        expect(meters.map((meter) => meter.attributes('aria-valuenow'))).toEqual(['72', '40']);
    });

    it('draws the share of pieces finished as a short meter with its rounded percent beside it', () => {
        const view = mount(RecipePage, {
            props: {
                node: {
                    key: 'recipe',
                    title: '',
                    renderer: 'core:components/Page/RecipePage',
                    root: part({
                        tag: 'progress', renderer: 'core:components/Progress/LayoutProgress',
                        key: 'plan',
                        style: 'share',
                        progress: { value: 3, max: 8, label: 'Plan 4', unit: 'tasks' },
                    }),
                },
            },
        });

        expect(view.get('[role="meter"]').attributes('aria-valuetext')).toBe('3 of 8 tasks');
        expect(view.text()).toContain('38%');
    });

    it('draws the leading and trailing parts of a row with only its title linking, and each fact piece as its own link', () => {
        const view = mount(RecipePage, {
            props: {
                node: {
                    key: 'recipe',
                    title: '',
                    renderer: 'core:components/Page/RecipePage',
                    root: part({
                        tag: 'box', renderer: 'core:components/Box/LayoutBox',
                        key: 'root',
                        style: 'stack',
                        children: [
                            part({
                                tag: 'collection', renderer: 'core:components/Collection/LayoutCollection',
                                key: 'rows',
                                style: 'list',
                                rows: [
                                    {
                                        key: 'run-1',
                                        label: 'Run 1',
                                        value: '',
                                        query: {},
                                        isCurrent: true,
                                        hasColumns: false,
                                        href: '/runs/1',
                                        leading: [part({ tag: 'text', renderer: 'core:components/Text/LayoutText', key: 'driver', style: 'plain', text: 'Claude' })],
                                        trailing: [part({ tag: 'text', renderer: 'core:components/Text/LayoutText', key: 'state', style: 'plain', text: 'Running' })],
                                    },
                                ],
                            }),
                            part({
                                tag: 'collection', renderer: 'core:components/Collection/LayoutCollection',
                                key: 'facts',
                                style: 'facts',
                                rows: [
                                    {
                                        key: 'waits',
                                        label: 'Waits for',
                                        value: '',
                                        query: {},
                                        isCurrent: false,
                                        hasColumns: false,
                                        fact: {
                                            pieces: [
                                                { label: 'Task 3', href: '/tasks/3' },
                                                { label: 'Task 4' },
                                            ],
                                        },
                                    },
                                ],
                            }),
                        ],
                    }),
                },
            },
            global: {
                stubs: {
                    Link: {
                        props: ['href'],
                        template: '<a :href="href"><slot /></a>',
                    },
                },
            },
        });
        const row = view.get('li');

        expect(row.findAll('a')).toHaveLength(1);
        expect(row.get('a').attributes('href')).toBe('/runs/1');
        expect(row.text()).toContain('Claude');
        expect(row.text()).toContain('Running');
        expect(view.get('dd').findAll('a')).toHaveLength(1);
        expect(view.get('dd').text()).toContain('Task 4');
    });

    it('follows the row link when the row is clicked anywhere, and draws the hover only on a row that opens', async () => {
        const view = mount(RecipePage, {
            props: {
                node: {
                    key: 'recipe',
                    title: '',
                    renderer: 'core:components/Page/RecipePage',
                    root: part({
                        tag: 'collection', renderer: 'core:components/Collection/LayoutCollection',
                        key: 'rows',
                        style: 'list',
                        rows: [
                            {
                                key: 'run-1',
                                label: 'Run 1',
                                value: 'Running',
                                query: {},
                                isCurrent: false,
                                hasColumns: false,
                                href: '/runs/1',
                            },
                            {
                                key: 'run-2',
                                label: 'Run 2',
                                value: 'Stopped',
                                query: {},
                                isCurrent: false,
                                hasColumns: false,
                            },
                        ],
                    }),
                },
            },
            global: {
                stubs: {
                    Link: {
                        props: ['href'],
                        template: '<a :href="href" @click.prevent><slot /></a>',
                    },
                },
            },
        });
        const [opening, plain] = view.findAll('li');
        const followed = vi.fn();
        opening.get('a').element.addEventListener('click', followed);

        await opening.get('span.shrink-0').trigger('click');

        expect(followed).toHaveBeenCalledTimes(1);
        expect(opening.get('div').classes()).toContain('hover:bg-hover');
        expect(plain.get('div').classes()).not.toContain('hover:bg-hover');
    });

    it('draws a row in columns as a grid whose state stands in the last column, with or without a meter before it', () => {
        const state = part({ tag: 'text', renderer: 'core:components/Text/LayoutText', key: 'state', style: 'badge', text: 'Signed in' });
        const view = mount(RecipePage, {
            props: {
                node: {
                    key: 'recipe',
                    title: '',
                    renderer: 'core:components/Page/RecipePage',
                    root: part({
                        tag: 'collection', renderer: 'core:components/Collection/LayoutCollection',
                        key: 'rows',
                        style: 'list',
                        rows: [
                            {
                                key: 'measured',
                                label: 'Work',
                                value: '',
                                query: {},
                                isCurrent: false,
                                hasColumns: true,
                                trailing: [part({ tag: 'text', renderer: 'core:components/Text/LayoutText', key: 'usage', style: 'plain', text: '72' }), state],
                            },
                            {
                                key: 'unmeasured',
                                label: 'Personal',
                                value: '',
                                query: {},
                                isCurrent: false,
                                hasColumns: true,
                                trailing: [state],
                            },
                        ],
                    }),
                },
            },
        });
        const [measured, unmeasured] = view.findAll('li > div');
        const cells = (row: typeof measured) =>
            row
                .findAll(':scope > span')
                .slice(-2)
                .map((cell) => cell.text());

        expect(measured.classes()).toContain('grid');
        expect(cells(measured)).toEqual(['72', state.text]);
        expect(cells(unmeasured)).toEqual(['', state.text]);
    });

    it('draws a settings group in the kit rows with the value below its label in a block row, chips and a switch only where declared', () => {
        const view = mount(RecipePage, {
            props: {
                node: {
                    key: 'recipe',
                    title: '',
                    renderer: 'core:components/Page/RecipePage',
                    root: part({
                        tag: 'box', renderer: 'core:components/Box/LayoutBox',
                        key: 'settings',
                        style: 'settings',
                        children: [
                            part({ tag: 'text', renderer: 'core:components/Text/LayoutText', key: 'title', style: 'heading', text: 'Profile' }),
                            part({ tag: 'text', renderer: 'core:components/Text/LayoutText', key: 'help', style: 'muted', text: 'Who it works as' }),
                            part({
                                tag: 'box', renderer: 'core:components/Box/LayoutBox',
                                key: 'rows',
                                style: 'settings-group',
                                children: [
                                    part({
                                        tag: 'box', renderer: 'core:components/Box/LayoutBox',
                                        key: 'row-models',
                                        style: 'setting-block',
                                        children: [
                                            part({ tag: 'text', renderer: 'core:components/Text/LayoutText', key: 'title', style: 'plain', text: 'Models' }),
                                            part({
                                                tag: 'box', renderer: 'core:components/Box/LayoutBox',
                                                key: 'models',
                                                style: 'row',
                                                children: [part({ tag: 'text', renderer: 'core:components/Text/LayoutText', key: 'chip-0', style: 'chip', text: 'fast' })],
                                            }),
                                        ],
                                    }),
                                ],
                            }),
                        ],
                    }),
                },
            },
        });

        expect(view.get('section').attributes('aria-label')).toBe('Profile');
        expect(view.find('[role="group"]').exists()).toBe(true);
        expect(view.get('.flex-col.items-stretch').text()).toContain('Models');
        expect(view.get('.flex-col.items-stretch').text()).toContain('fast');
        expect(view.find('[role="switch"]').exists()).toBe(false);
    });

    it('opens the menu of a focused row with the Menu key or Shift and F10, only when the row has one', async () => {
        const view = mount(RecipePage, {
            attachTo: document.body,
            props: {
                node: {
                    key: 'recipe',
                    title: '',
                    renderer: 'core:components/Page/RecipePage',
                    root: part({
                        tag: 'collection', renderer: 'core:components/Collection/LayoutCollection',
                        key: 'rows',
                        style: 'list',
                        rows: [
                            {
                                key: 'with-menu',
                                label: 'With menu',
                                value: '',
                                query: {},
                                isCurrent: false,
                                hasColumns: false,
                                menu: {
                                    key: 'task',
                                    label: 'Actions for task 1',
                                    groups: [{ key: 'main', items: [{ key: 'open', label: 'Open', href: '/tasks/1', method: 'GET' }] }],
                                },
                            },
                            { key: 'plain', label: 'Plain', value: '', query: {}, isCurrent: false, hasColumns: false },
                        ],
                    }),
                },
            },
            global: { stubs: { Link: { props: ['href'], template: '<a :href="href"><slot /></a>' } } },
        });
        const rows = view.findAll('li');

        const shownMenus = () =>
            view.findAll<HTMLElement>('[role="menu"]').filter((menu) => menu.element.style.display !== 'none');

        await rows[1].trigger('keydown', { key: 'ContextMenu' });
        expect(shownMenus()).toHaveLength(0);

        await rows[0].trigger('keydown', { key: 'F10', shiftKey: true });
        expect(shownMenus()).toHaveLength(1);
        view.unmount();
    });

    it('draws a card box as a labelled group with its icon, title, badge and permitted action', () => {
        const view = mount(RecipePage, {
            props: {
                node: {
                    key: 'recipe',
                    title: '',
                    renderer: 'core:components/Page/RecipePage',
                    root: part({
                        tag: 'box', renderer: 'core:components/Box/LayoutBox',
                        key: 'question-4',
                        style: 'card',
                        children: [
                            part({
                                tag: 'box', renderer: 'core:components/Box/LayoutBox',
                                key: 'head',
                                style: 'row',
                                children: [
                                    part({ tag: 'text', renderer: 'core:components/Text/LayoutText', key: 'icon', style: 'icon', text: 'speech' }),
                                    part({ tag: 'text', renderer: 'core:components/Text/LayoutText', key: 'title', style: 'plain', text: 'Which branch?' }),
                                    part({ tag: 'text', renderer: 'core:components/Text/LayoutText', key: 'badge', style: 'badge', text: 'Waiting', tone: 'warn' }),
                                ],
                            }),
                            part({
                                tag: 'box', renderer: 'core:components/Box/LayoutBox',
                                key: 'actions',
                                style: 'row',
                                children: [
                                    part({
                                        tag: 'action', renderer: 'core:components/Action/LayoutAction',
                                        key: 'answer',
                                        style: 'bordered',
                                        size: 'normal',
                                        text: 'Answer',
                                        action: { query: {}, href: '/chat/4', submits: false },
                                    }),
                                ],
                            }),
                        ],
                    }),
                },
            },
            global: { stubs: { Link: { props: ['href'], template: '<a :href="href"><slot /></a>' } } },
        });
        const card = view.get('[role="group"]');

        expect(card.attributes('aria-label')).toBe('Which branch?');
        expect(card.text()).toContain('Waiting');
        expect(card.get('a').attributes('href')).toBe('/chat/4');
    });

    it('shows only the reader with Back to the owning list at a record address, and sets the reader width', () => {
        const view = mount(RecipePage, {
            props: {
                node: {
                    key: 'recipe',
                    title: '',
                    renderer: 'core:components/Page/RecipePage',
                    root: part({
                        tag: 'box', renderer: 'core:components/Box/LayoutBox',
                        key: 'split',
                        style: 'split',
                        split: {
                            listWidth: 430,
                            narrowShows: 'reader',
                            readerWidth: 'settings',
                            back: { href: '/tasks?state=open&page=2', label: 'Tasks' },
                        },
                        children: [
                            part({ tag: 'box', renderer: 'core:components/Box/LayoutBox', key: 'list', style: 'stack' }),
                            part({ tag: 'text', renderer: 'core:components/Text/LayoutText', key: 'facts', style: 'plain', text: 'Facts' }),
                        ],
                    }),
                },
            },
            global: { stubs: { Link: { props: ['href'], template: '<a :href="href"><slot /></a>' } } },
        });

        expect(view.find('a[href="/tasks?state=open&page=2"]').text()).toContain('Tasks');
        expect(view.findAll('section')[0].classes()).toContain('hidden');
        expect(view.find('.max-w-180').text()).toContain('Facts');
    });

    it('keeps the title and creation on the first line of the bar, the views and search after them', () => {
        const view = mount(RecipePage, {
            props: {
                node: {
                    key: 'recipe',
                    title: '',
                    renderer: 'core:components/Page/RecipePage',
                    root: part({
                        tag: 'box', renderer: 'core:components/Box/LayoutBox',
                        key: 'header',
                        style: 'bar',
                        children: ['title', 'views', 'search', 'creation'].map((key) =>
                            part({ tag: 'text', renderer: 'core:components/Text/LayoutText', key, style: 'plain', text: key }),
                        ),
                    }),
                },
            },
        });
        const slots = view.findAll('[data-layout-box="bar"] > div');

        expect(slots.map((slot) => slot.text())).toEqual(['title', 'views', 'search', 'creation']);
        expect(slots[3].classes()).toContain('order-3');
        expect(slots[1].classes()).toContain('w-full');
    });

    it('draws a reader box in the kit Reader: the wrapping title, the metadata line, the actions and the body', () => {
        const view = mount(RecipePage, {
            props: {
                node: {
                    key: 'recipe',
                    title: '',
                    renderer: 'core:components/Page/RecipePage',
                    root: part({
                        tag: 'box', renderer: 'core:components/Box/LayoutBox',
                        key: 'detail',
                        style: 'reader',
                        children: [
                            part({ tag: 'text', renderer: 'core:components/Text/LayoutText', key: 'title', style: 'heading', text: 'A long title' }),
                            part({
                                tag: 'box', renderer: 'core:components/Box/LayoutBox',
                                key: 'metadata',
                                style: 'row',
                                children: [part({ tag: 'text', renderer: 'core:components/Text/LayoutText', key: 'plan', style: 'plain', text: 'Plan 2' })],
                            }),
                            part({
                                tag: 'box', renderer: 'core:components/Box/LayoutBox',
                                key: 'actions',
                                style: 'row',
                                children: [part({ tag: 'text', renderer: 'core:components/Text/LayoutText', key: 'open', style: 'plain', text: 'Open' })],
                            }),
                            part({ tag: 'text', renderer: 'core:components/Text/LayoutText', key: 'body', style: 'plain', text: 'Body text' }),
                        ],
                    }),
                },
            },
        });

        expect(view.get('article h2').text()).toBe('A long title');
        expect(view.get('article header').text()).toContain('Plan 2');
        expect(view.get('article header').text()).toContain('Open');
        expect(view.get('article > div').text()).toContain('Body text');
    });

    it('opens a dialog from its opener, keeps its form inside, and returns the focus to the opener on Cancel', async () => {
        const view = mount(RecipePage, {
            attachTo: document.body,
            props: {
                node: {
                    key: 'recipe',
                    title: '',
                    renderer: 'core:components/Page/RecipePage',
                    root: part({
                        tag: 'dialog', renderer: 'core:components/Dialog/LayoutDialog',
                        key: 'create',
                        style: 'dialog',
                        dialog: { title: 'Create task', confirmation: 'Task created' },
                        children: [
                            part({
                                tag: 'action', renderer: 'core:components/Action/LayoutAction',
                                key: 'open',
                                style: 'bordered',
                                size: 'normal',
                                text: 'Create task',
                                action: { query: {}, submits: false },
                            }),
                            part({
                                tag: 'form', renderer: 'core:components/Form/LayoutForm',
                                key: 'form',
                                style: 'stack',
                                form: { method: 'POST', href: '/tasks', fixed: {}, isKeyed: true, holdsSeen: false },
                                children: [],
                            }),
                        ],
                    }),
                },
            },
        });

        expect(document.body.querySelector('[role="dialog"]')).toBeNull();

        const opener = view.get('button');
        opener.element.focus();
        await opener.trigger('click');

        expect(document.body.querySelector('[role="dialog"]')).not.toBeNull();
        expect(document.body.querySelector('form[data-layout-form="stack"]')).not.toBeNull();

        const cancel = [...document.body.querySelectorAll('button')].find((button) => button.textContent === 'Cancel');
        cancel?.click();
        await view.vm.$nextTick();

        expect(document.body.querySelector('[role="dialog"]')).toBeNull();
        expect(document.activeElement).toBe(opener.element);
        view.unmount();
    });

    it('draws a page of one full-height part edge to edge with no head and no padding', () => {
        const view = mount(RecipePage, {
            props: {
                node: {
                    key: 'recipe',
                    title: '',
                    renderer: 'core:components/Page/RecipePage',
                    root: part({
                        tag: 'box', renderer: 'core:components/Box/LayoutBox',
                        key: 'home',
                        style: 'full',
                        children: [part({ tag: 'text', renderer: 'core:components/Text/LayoutText', key: 'home-part', style: 'plain', text: 'Home' })],
                    }),
                },
            },
        });

        expect(view.get('[data-layout-box="full"]').classes()).toEqual(
            expect.arrayContaining(['h-full', 'min-h-0', 'flex-col']),
        );
        expect(view.find('[data-layout-box="page-head"]').exists()).toBe(false);
        expect(view.classes()).not.toContain('p-4');
        expect(view.get('[data-layout-box="full"]').text()).toBe('Home');
    });

    it('draws a headed page as a head bar above its padded body', () => {
        const view = mount(RecipePage, {
            props: {
                node: {
                    key: 'recipe',
                    title: '',
                    renderer: 'core:components/Page/RecipePage',
                    root: part({
                        tag: 'box', renderer: 'core:components/Box/LayoutBox',
                        key: 'detail',
                        style: 'page',
                        children: [
                            part({
                                tag: 'box', renderer: 'core:components/Box/LayoutBox',
                                key: 'header',
                                style: 'page-head',
                                children: [part({ tag: 'text', renderer: 'core:components/Text/LayoutText', key: 'title', style: 'heading', text: 'Run 7' })],
                            }),
                            part({
                                tag: 'box', renderer: 'core:components/Box/LayoutBox',
                                key: 'body',
                                style: 'page-body',
                                children: [part({ tag: 'text', renderer: 'core:components/Text/LayoutText', key: 'abstract', style: 'muted', text: 'Ended' })],
                            }),
                        ],
                    }),
                },
            },
        });

        expect(view.get('[data-layout-box="page-head"]').text()).toContain('Run 7');
        expect(view.get('[data-layout-box="page-head"]').classes()).toContain('border-b');
        expect(view.get('[data-layout-box="page-body"]').text()).toBe('Ended');
    });

    it('draws a polite status line, a failure with Retry, a zoned time, a fact with its badge and a count in its own words', () => {
        const view = mount(RecipePage, {
            props: {
                node: {
                    key: 'recipe',
                    title: '',
                    renderer: 'core:components/Page/RecipePage',
                    root: part({
                        tag: 'box', renderer: 'core:components/Box/LayoutBox',
                        key: 'root',
                        style: 'stack',
                        children: [
                            part({ tag: 'notice', renderer: 'core:components/Notice/LayoutNotice', key: 'status', style: 'status', text: '' }),
                            part({ tag: 'notice', renderer: 'core:components/Notice/LayoutNotice', key: 'retry', style: 'retry', text: 'The receipt could not be read' }),
                            part({ tag: 'text', renderer: 'core:components/Text/LayoutText', key: 'ended', style: 'zoned-time', text: 'Ended', detail: '2026-11-29T20:00:00Z' }),
                            part({
                                tag: 'collection', renderer: 'core:components/Collection/LayoutCollection',
                                key: 'facts',
                                style: 'facts',
                                rows: [
                                    {
                                        key: 'state',
                                        label: 'State',
                                        value: 'Ended',
                                        query: {},
                                        isCurrent: false,
                                        hasColumns: false,
                                        trailing: [part({ tag: 'text', renderer: 'core:components/Text/LayoutText', key: 'badge', style: 'badge', text: 'Passed' })],
                                    },
                                ],
                            }),
                            part({
                                tag: 'progress', renderer: 'core:components/Progress/LayoutProgress',
                                key: 'phases',
                                style: 'counted',
                                text: '3 of 5 phases done',
                                progress: { value: 3, max: 5, label: 'Plan 4', unit: 'phases' },
                            }),
                        ],
                    }),
                },
            },
        });

        const status = view.get('[data-layout-notice="status"]');
        expect(status.attributes('role')).toBe('status');
        expect(status.attributes('aria-live')).toBe('polite');
        expect(view.get('[data-layout-notice="retry"]').attributes('role')).toBe('alert');
        expect(view.get('[data-layout-notice="retry"] button').text()).toBe('Retry');
        expect(view.get('[data-layout-text="zoned-time"] time').attributes('datetime')).toBe('2026-11-29T20:00:00Z');
        expect(view.get('dd').text()).toContain('Passed');
        expect(view.get('[role="progressbar"]').attributes('aria-valuetext')).toBe('3 of 5 phases done');
    });
});
