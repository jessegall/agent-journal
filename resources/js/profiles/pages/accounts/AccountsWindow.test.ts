// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';
import type { AccountListData } from '@generated/types/accounts';

let address = '/accounts';

vi.mock('@inertiajs/vue3', async () => ({
    ...(await vi.importActual<object>('@inertiajs/vue3')),
    usePage: () => ({
        url: address,
        props: { drivers: [], viewer: { id: 'user-accounts' } },
    }),
    router: { on: () => () => undefined, reload: () => undefined, visit: () => undefined },
}));
vi.mock('./partials/AccountRow.vue', () => ({ default: { template: '<li />' } }));
vi.mock('./partials/AddAccountWizard.vue', () => ({ default: { template: '<div />' } }));
vi.mock('./partials/AccountRecovery.vue', () => ({ default: { template: '<div />' } }));

const { default: AccountsWindow } = await import('./AccountsWindow.vue');

function page(): ReturnType<typeof mount> {
    return mount(AccountsWindow, {
        props: { rows: [], methods: [], attempts: [], pendingCleanups: [] } as unknown as AccountListData,
    });
}

describe('the Accounts page', () => {
    it("offers Back to New chat when New chat's Change the defaults led here, which reopens New chat", () => {
        address = '/accounts?back=new-chat';

        const back = page().get('[data-back-to-new-chat]');

        expect(back.text()).toBe('Back to New chat');
        expect(back.attributes('href')).toBe('/?newChat=1');
    });

    it('offers no way back when it was opened on its own', () => {
        address = '/accounts';

        expect(page().find('[data-back-to-new-chat]').exists()).toBe(false);
    });
});
