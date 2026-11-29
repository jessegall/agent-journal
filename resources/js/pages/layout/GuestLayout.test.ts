// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { defineComponent, h } from 'vue';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/vue3', async (actual) => ({
    ...(await actual<typeof import('@inertiajs/vue3')>()),
    usePage: () => ({ props: {}, url: '/login' }),
    Head: defineComponent({
        props: { title: { type: String, required: true } },
        setup: (head) => () => h('title', { 'data-head': '' }, head.title),
    }),
}));

const { default: GuestLayout } = await import('./GuestLayout.vue');

describe('the guest layout', () => {
    it('names the tab and draws its page at full height outside the shell', () => {
        const view = mount(GuestLayout, {
            props: {
                title: 'Sign in',
                page: {
                    root: {
                        tag: 'box',
                        key: 'sign-in',
                        style: 'full',
                        size: null,
                        text: null,
                        detail: null,
                        rows: [],
                        tabs: [],
                        children: [
                            {
                                tag: 'text',
                                key: 'sign-in-part',
                                style: 'plain',
                                size: null,
                                text: 'Sign in',
                                detail: null,
                                rows: [],
                                tabs: [],
                                children: [],
                            },
                        ],
                    },
                },
            },
        });

        expect(view.get('[data-head]').text()).toBe('Sign in');
        expect(view.get('[data-layout-box="full"]').text()).toBe('Sign in');
    });
});
