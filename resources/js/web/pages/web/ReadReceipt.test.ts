// @vitest-environment happy-dom
import { mount } from '@vue/test-utils';
import { describe, expect, it, vi } from 'vitest';

const markTargetRead = vi.fn(async () => undefined);

vi.mock('@library/notifications', () => ({ useNotifications: () => ({ markTargetRead }) }));

const { default: ReadReceipt } = await import('./ReadReceipt.vue');

describe('the read receipt part', () => {
    it('marks the shown target read, and the next one when the page moves on to it', async () => {
        const view = mount(ReadReceipt, { props: { targetKey: 'run', targetId: 'run-1' } });

        expect(markTargetRead).toHaveBeenLastCalledWith('run', 'run-1');

        await view.setProps({ targetId: 'run-2' });

        expect(markTargetRead).toHaveBeenLastCalledWith('run', 'run-2');
        expect(markTargetRead).toHaveBeenCalledTimes(2);
        expect(view.find('span[hidden]').exists()).toBe(true);
    });
});
