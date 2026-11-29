// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { defineComponent } from 'vue';
import { describe, expect, it, vi } from 'vitest';
import AskInboxPane from './AskInboxPane.vue';

vi.mock('@inertiajs/vue3', () => ({
    Head: defineComponent({ name: 'Head', render: () => null }),
    Link: { props: ['href'], template: '<a :href="href"><slot /></a>' },
}));

describe('the asks window on Home', () => {
    it('leaves the heading to the window frame and links to the asks page', () => {
        const view = mount(AskInboxPane, { props: { items: [], inboxUrl: '/asks' } });

        expect(view.get('a').attributes('href')).toBe('/asks');
        expect(view.find('h1').exists()).toBe(false);
        expect(view.findComponent({ name: 'Head' }).exists()).toBe(false);
    });
});
