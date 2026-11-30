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
    it('gives the guest page a title and passes the initial values to the form', async () => {
        const view = mount(GuestLayout, {
            props: {
                title: 'Sign in',
                page: {
                    key: 'sign-in',
                    title: 'Sign in',
                    renderer: 'login:pages/login/Show',
                    body: {
                        key: 'form',
                        renderer: 'login:pages/login/partials/SignInForm',
                        props: {
                            email: 'sample@example.test',
                            password: 'local-test-password',
                            shouldRemember: false,
                        },
                    },
                },
            },
        });

        expect(view.get('[data-head]').text()).toBe('Sign in');
        await vi.waitFor(() => expect(view.get('input[name="email"]').element).toHaveProperty(
            'value',
            'sample@example.test',
        ));
    });
});
