// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';

const { default: LinkProjectWays } = await import('./LinkProjectWays.vue');

function ways() {
    return mount(LinkProjectWays, {
        props: { canImport: false },
        slots: { line: '<p data-line>the line</p>' },
    });
}

describe('the ways to link a project', () => {
    afterEach(() => {
        delete (window as unknown as Record<string, unknown>).showDirectoryPicker;
    });

    it('shows the folder name literally, spaces and ampersands kept, then the line to run there', async () => {
        (window as unknown as Record<string, unknown>).showDirectoryPicker = vi.fn(async () => ({ name: 'Q3 plans & notes' }));
        const view = ways();

        await view.get('[data-way-folder]').trigger('click');
        await flushPromises();

        expect(view.get('[data-picked-folder]').text()).toContain('Open a terminal in Q3 plans & notes and run this line.');
        expect(view.find('[data-line]').exists()).toBe(true);
    });

    it('says a cancelled picker made no line', async () => {
        (window as unknown as Record<string, unknown>).showDirectoryPicker = vi.fn(async () => {
            throw new DOMException('cancelled', 'AbortError');
        });
        const view = ways();

        await view.get('[data-way-folder]').trigger('click');
        await flushPromises();

        expect(view.get('[data-folder-notice]').text()).toBe('No folder was chosen, so no line was made.');
        expect(view.find('[data-picked-folder]').exists()).toBe(false);
    });

    it('offers no folder choice without the picker, and the terminal line stays', () => {
        const view = ways();

        expect(view.find('[data-way-folder]').exists()).toBe(false);
        expect(view.find('[data-line]').exists()).toBe(true);
    });
});
