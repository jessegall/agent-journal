// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { defineComponent, h } from 'vue';
import { describe, expect, it, vi } from 'vitest';

type Reload = { values: Record<string, string>; options?: { onNetworkError?: () => boolean } };
const reloads: Reload[] = [];

vi.mock('@library/useWindowQuery', () => ({
    useWindowReload: () => (values: Record<string, string>, options?: Reload['options']) =>
        reloads.push({ values, options }),
}));
vi.mock('@library/liveConnection', () => ({ liveStage: 'subscribed', retryLiveConnection: vi.fn() }));
vi.mock('@/web/pages/web/partials/ActivityWindow.vue', () => ({
    default: defineComponent({
        props: { events: { type: Array, required: true } },
        emits: ['older'],
        setup: (props, { emit }) => () =>
            h('button', { 'data-older': '', onClick: () => emit('older') }, String(props.events.length)),
    }),
}));

const { default: ActivityFeedPart } = await import('./ActivityFeedPart.vue');

const event = (id: string) => ({ id, occurredAt: `2026-11-29T20:0${id}:00Z` });

describe('the activity feed part', () => {
    it('keeps shown events when a new read joins, and reads the older page again after a failed read', async () => {
        const view = mount(ActivityFeedPart, { props: { events: [event('2')], hasOlder: true } as never });

        await view.setProps({ events: [event('3')] } as never);
        expect(view.get('[data-older]').text()).toBe('2');

        await view.get('[data-older]').trigger('click');
        expect(reloads).toHaveLength(1);
        expect(reloads[0].values).toEqual({ before: '2' });

        reloads[0].options?.onNetworkError?.();
        await view.get('[data-older]').trigger('click');
        expect(reloads).toHaveLength(2);
    });
});
