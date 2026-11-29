// @vitest-environment happy-dom
import type { ProjectTreeEntryData, ProjectWindowData } from '@generated/types/connections';
import { mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';

const reload = vi.fn();

vi.mock('@library/useWindowQuery', () => ({ useWindowReload: () => reload }));
vi.mock('@inertiajs/vue3', () => ({ Link: { template: '<a><slot /></a>' } }));

const { default: ProjectTreePart } = await import('./ProjectTreePart.vue');

function entry(path: string, isFolder: boolean, more: Partial<ProjectTreeEntryData> = {}): ProjectTreeEntryData {
    return { path, name: path.split('/').pop() ?? path, isFolder, size: 0, isOpen: false, isLoading: false, isFailed: false, children: [], ...more };
}

function windowData(status: ProjectWindowData['status'], entries: ProjectTreeEntryData[] = []): ProjectWindowData {
    return { status, projectLabel: 'Shop', machineLabel: 'Owner laptop', connectAddress: '/connections', entries };
}

afterEach(() => {
    reload.mockClear();
    vi.useRealTimers();
});

describe('the Project window', () => {
    it('asks the server for this window with the folder it opened', async () => {
        const view = mount(ProjectTreePart, {
            props: windowData('ready', [entry('src', true), entry('README.md', false)]),
            attachTo: document.body,
        });

        await view.findAll('[role="treeitem"]')[0].trigger('keydown', { key: 'ArrowRight' });

        expect(reload).toHaveBeenCalledTimes(1);
        expect(reload.mock.calls[0][0]).toEqual({ open: ['src'] });
        view.unmount();
    });

    it('tells an empty project from a failed read', () => {
        const empty = mount(ProjectTreePart, { props: windowData('ready') });
        const failed = mount(ProjectTreePart, { props: windowData('failed') });

        expect(empty.find('[role="alert"]').exists()).toBe(false);
        expect(failed.find('[role="alert"]').exists()).toBe(true);
    });

    it('shows the skeleton while the host has not answered, asks again, then offers Retry', async () => {
        vi.useFakeTimers();
        const view = mount(ProjectTreePart, { props: windowData('pending') });

        expect(view.find('[aria-busy="true"]').exists()).toBe(true);

        for (let poll = 1; poll <= 10; poll++) {
            await vi.advanceTimersByTimeAsync(700);
            await view.setProps(windowData('pending'));
        }

        expect(reload).toHaveBeenCalledTimes(10);
        expect(view.find('[role="alert"]').exists()).toBe(true);

        await view.get('[role="alert"] button').trigger('click');
        expect(reload).toHaveBeenCalledTimes(11);
    });

    it('shows the tree once the host answered', async () => {
        const view = mount(ProjectTreePart, { props: windowData('pending') });

        await view.setProps(windowData('ready', [entry('src', true)]));

        expect(view.findAll('[role="treeitem"]')).toHaveLength(1);
    });
});
