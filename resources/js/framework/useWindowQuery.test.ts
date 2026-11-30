// @vitest-environment happy-dom
import { router } from '@inertiajs/vue3';
import { mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h } from 'vue';
import { provideHostProp } from './hostProp';
import { provideWindowKey, useWindowReload } from './useWindowQuery';
import { windowFields } from './windowState';

vi.mock('@inertiajs/vue3', () => ({
    router: { on: vi.fn(), reload: vi.fn() },
    usePage: () => ({ url: '/', props: {} }),
}));

function reloadIn(key: string): ReturnType<typeof useWindowReload> {
    let reload: ReturnType<typeof useWindowReload> | undefined;
    const Child = defineComponent({ setup: () => { reload = useWindowReload(); return () => h('div'); } });
    mount(defineComponent({
        setup: () => {
            provideWindowKey(key);
            provideHostProp('window_files');

            return () => h(Child);
        },
    }));

    return reload!;
}

describe('reloading one Home window', () => {
    afterEach(() => vi.mocked(router.reload).mockClear());

    it('changes the selected copy without adding the choice to the address', () => {
        window.history.replaceState(null, '', '/');
        reloadIn('connections.file')({ path: 'a.go' });

        reloadIn('connections.file~abcdef123456')({ path: 'b.go', q: undefined });

        expect(vi.mocked(router.reload).mock.calls[1][0]).toEqual({ only: ['window_files'] });
        expect(windowFields('connections.file').path).toBe('a.go');
        expect(windowFields('connections.file~abcdef123456').path).toBe('b.go');
        expect(window.location.search).toBe('');
    });
});
