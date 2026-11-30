// @vitest-environment happy-dom
import type {
    ConnectProjectWindowData,
    InstallAttemptRowData,
} from '@generated/types/connections';
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';

const reload = vi.fn();
const destroy = vi.fn();
// The page's issue action answers with the line as its one-time flash.
const keyedPost = vi.fn(
    (
        _url: string,
        _body: Record<string, unknown>,
        _key: string,
        outcome: KeyedOutcome,
    ) => {
        outcome.onAccepted({
            issuedLine: {
                installLine: LINE,
                expiresAt: new Date(Date.now() + 600_000).toISOString(),
                invitationId: 'one',
                attemptReference: 'IA-ABCDEFGH',
                attemptVersion: keyedPost.mock.calls.length,
            },
        });
        outcome.onFinish?.();
    },
);

type KeyedOutcome = {
    onAccepted: (flash: Record<string, unknown>) => void;
    onFinish?: () => void;
};

const pageUrl = vi.hoisted(() => ({ value: '/connections' }));

vi.mock('@inertiajs/vue3', () => ({
    router: { reload, delete: destroy },
    usePage: () => ({ url: pageUrl.value }),
    Link: { props: ['href'], template: '<a :href="href"><slot /></a>' },
}));
vi.mock('@library/keyedPost', () => ({ keyedPost }));
vi.mock('@generated/routes/connections', () => ({
    integrations: () => ({ url: '/connections/integrations' }),
}));
vi.mock('@generated/routes/connections/invitations', () => ({
    issue: () => ({ url: '/project-connections/invitations' }),
    revoke: ({ invitation }: { invitation: string }) => ({
        url: `/project-connections/invitations/${invitation}`,
    }),
}));
vi.mock('@generated/routes/connections/bindings', () => ({
    revoke: ({ binding }: { binding: string }) => ({
        url: `/project-connections/bindings/${binding}`,
    }),
    revokeChosen: () => ({
        url: '/project-connections/bindings/revoke',
    }),
}));

const { default: ConnectProjectWindow } =
    await import('./ConnectedProjects.vue');

const LINE =
    'curl -fsSL https://journal.example.com/install/Tk3_x-9QvZ0aB1cD2eF3gH4iJ5kL6mN7oP8qR9sT0u | sh';

const HOLD = 'Switch on Connect projects on other machines in Settings first.';

function windowData(
    canIssue: boolean,
    attempts: InstallAttemptRowData[] = [],
): ConnectProjectWindowData {
    return {
        serverName: 'journal.example.com',
        origin: 'https://journal.example.com',
        canIssue,
        pauseReasons: canIssue ? [] : [HOLD],
        projects: [
            {
                id: 'project-1',
                label: 'Shop',
                environments: [
                    { id: 'environment-main', label: 'Main' },
                    { id: 'environment-research', label: 'Research' },
                ],
            },
        ],
        imports: { rows: [], nextCursor: null },
    importAccounts: [],
    repositories: [],
        release: {
            release: '1.0.0',
            targets: [
                {
                    name: 'darwin-arm64',
                    bytes: 9_000_000,
                    isMeasured: true,
                    prerequisites: ['git', 'curl'],
                    isSupported: true,
                },
                {
                    name: 'linux-amd64',
                    bytes: 9_000_000,
                    isMeasured: true,
                    prerequisites: [],
                    isSupported: false,
                },
            ],
            missingCapabilities: [],
        },
        attempts: { rows: attempts, nextCursor: null },
        bindings: {
            rows: [
                {
                    id: 'binding-1',
                    machineLabel: 'Owner laptop',
                    projectLabel: 'Shop',
                    lastContactAt: null,
                    state: 'ready',
                    projectId: 'project-1',
                    environmentId: 'environment-main',
                    environmentLabel: 'Main',
                    capabilities: [],
                    presenceExpiresAt: null,
                    revokedAt: null,
                    stateText: 'Ready.',
                    signIns: [],
                    supportRecord: [],
                },
            ],
            serverTime: new Date().toISOString(),
            refreshAt: null,
            nextCursor: null,
        },
    };
}

function windowWith(canIssue: boolean) {
    return mount(ConnectProjectWindow, {
        props: { data: windowData(canIssue) },
        global: { stubs: { teleport: true } },
    });
}

/** Mounts the page, whose one Link a project card makes the install line in place. */
async function openedWindow() {
    return windowWith(true);
}

function button(wrapper: ReturnType<typeof windowWith>, label: string) {
    const found = wrapper
        .findAll('button')
        .find((each) => each.text() === label);
    if (found === undefined) {
        throw new Error(`no ${label} button`);
    }

    return found;
}

afterEach(() => {
    vi.clearAllMocks();
    vi.unstubAllGlobals();
});

describe('ConnectedProjects', () => {
    it('shows each supported platform with its size and prerequisites and names a platform not offered yet', () => {
        const text = windowWith(true).text();

        expect(text).toMatch(
            /darwin-arm64: 9\.0 MB to\s+download and install\.\s+Needs\s+git, curl\./,
        );
        expect(text).toMatch(
            /linux-amd64 is not offered yet: the release does not\s+say what it needs installed first\./,
        );
    });

    it('clears the folder cancellation notice when a line is issued', async () => {
        vi.stubGlobal('showDirectoryPicker', vi.fn(async () => {
            throw new DOMException('cancelled', 'AbortError');
        }));
        const wrapper = await openedWindow();

        await wrapper.get('[data-way-folder]').trigger('click');
        await flushPromises();
        expect(wrapper.find('[data-folder-notice]').exists()).toBe(true);

        await button(wrapper, 'Generate install line').trigger('click');
        await flushPromises();

        expect(wrapper.find('input[readonly]').exists()).toBe(true);
        expect(wrapper.find('[data-folder-notice]').exists()).toBe(false);
    });

    it('generates a line, copies exactly its bytes and replaces it under the same action', async () => {
        const writeText = vi.fn();
        Object.defineProperty(navigator, 'clipboard', {
            value: { writeText },
            configurable: true,
        });
        const wrapper = await openedWindow();

        await button(wrapper, 'Generate install line').trigger('click');
        await flushPromises();
        await button(wrapper, 'Copy').trigger('click');
        await button(wrapper, 'Replace').trigger('click');
        await flushPromises();

        expect(writeText).toHaveBeenCalledWith(LINE);
        expect(
            (wrapper.find('input[readonly]').element as HTMLInputElement).value,
        ).toBe(LINE);
        const keys = keyedPost.mock.calls.map((call) => call[1].issuanceKey);
        expect(keys).toHaveLength(2);
        expect(keys[0]).toBe(keys[1]);
        expect(keyedPost.mock.calls[1][1]).toMatchObject({
            attemptReference: 'IA-ABCDEFGH',
            seenVersion: '1',
        });
    });

    it('draws one Link a project card that makes the line in place, with no second card or dialog', () => {
        const wrapper = windowWith(true);
        const card = wrapper.get('section[aria-labelledby="link-local-project"]');

        expect(card.get('h2').text()).toBe('Link a project');
        expect(card.text()).toContain('a project folder on a computer, linked to this journal.');
        expect(card.findAll('[data-link-project-ways] [role="group"] button').map((each) => each.text())).toEqual([
            'Clone a repository',
            'Use the terminal',
        ]);
        expect(card.findAll('button').map((each) => each.text())).toContain('Generate install line');
        expect(wrapper.findAll('section[aria-labelledby="link-local-project"]')).toHaveLength(1);
        expect(wrapper.text()).not.toContain('Connect a project');
        expect(wrapper.find('[role="dialog"]').exists()).toBe(false);
    });

    it('offers no install action while connecting projects is switched off, and still clones a repository', () => {
        const wrapper = windowWith(false);

        expect(wrapper.text()).toContain(HOLD);
        expect(
            wrapper.findAll('button').map((each) => each.text()),
        ).not.toContain('Generate install line');
        expect(wrapper.find('[data-import-repository]').exists()).toBe(true);
    });

    it('has no header of its own and shows the install line action in place', () => {
        const wrapper = mount(ConnectProjectWindow, {
            props: { data: windowData(true) },
            global: { stubs: { teleport: true } },
        });

        expect(wrapper.find('h1').exists()).toBe(false);
        expect(
            wrapper.findAll('button').map((each) => each.text()),
        ).toContain('Generate install line');
        expect(wrapper.text()).toContain('Owner laptop');
    });

    it('opens again with no line and a new action', async () => {
        const first = await openedWindow();
        await button(first, 'Generate install line').trigger('click');
        await flushPromises();
        first.unmount();

        const again = await openedWindow();
        expect(again.find('input[readonly]').exists()).toBe(false);
        await button(again, 'Generate install line').trigger('click');
        await flushPromises();

        expect(again.find('input[readonly]').exists()).toBe(true);
        expect(keyedPost.mock.calls[0][1].issuanceKey).not.toBe(
            keyedPost.mock.calls[1][1].issuanceKey,
        );
    });

    it('revokes a connected folder through its named dialog, answering only the page', async () => {
        const wrapper = await openedWindow();

        await button(wrapper, 'Revoke').trigger('click');
        await flushPromises();
        expect(wrapper.find('[role="dialog"]').text()).toContain('Revoke Owner laptop');
        expect(destroy).not.toHaveBeenCalled();
        await button(wrapper, 'Revoke connection').trigger('click');
        await flushPromises();

        expect(destroy).toHaveBeenCalledWith(
            '/project-connections/bindings/binding-1',
            expect.objectContaining({ only: ['page'], preserveState: true }),
        );
    });
    it('revokes every folder chosen on one machine in one action and shows each outcome', async () => {
        keyedPost.mockImplementationOnce((_url, _body, _key, outcome) => {
            outcome.onAccepted({ revokedBindings: { 'binding-1': 'Revoked' } });
        });
        const wrapper = await openedWindow();

        await button(wrapper, 'Choose all on Owner laptop').trigger('click');
        await button(wrapper, 'Revoke chosen (1)').trigger('click');
        await flushPromises();

        expect(keyedPost).toHaveBeenLastCalledWith(
            '/project-connections/bindings/revoke',
            { bindings: ['binding-1'] },
            expect.any(String),
            expect.any(Object),
            ['page'],
        );
        expect(wrapper.text()).toContain('Revoked');
    });

    it('joins an explicit environment of a connected project', async () => {
        const wrapper = await openedWindow();

        await button(wrapper, 'Join a project').trigger('click');
        await wrapper.find('#join-environment').trigger('click');
        await wrapper
            .findAll('[role="option"]')
            .find((option) => option.text() === 'Research')!
            .trigger('click');
        await button(wrapper, 'Generate install line').trigger('click');
        await flushPromises();

        expect(keyedPost.mock.calls[0][1]).toMatchObject({
            projectId: 'project-1',
            environmentId: 'environment-research',
        });
    });

    it('cancels the line at the version it saw and drops it from the window', async () => {
        destroy.mockImplementation(
            (_url: string, options: { onSuccess?: () => void }) =>
                options.onSuccess?.(),
        );
        const wrapper = await openedWindow();
        await button(wrapper, 'Generate install line').trigger('click');
        await flushPromises();

        await button(wrapper, 'Cancel').trigger('click');
        await flushPromises();

        expect(destroy).toHaveBeenCalledWith(
            '/project-connections/invitations/one',
            expect.objectContaining({ data: { seenVersion: 1 } }),
        );
        expect(wrapper.find('input[readonly]').exists()).toBe(false);
        expect(wrapper.text()).toContain('Cancelled.');
    });

    it('drops its line at once when the journal reports its attempt spent', async () => {
        const wrapper = await openedWindow();
        await button(wrapper, 'Generate install line').trigger('click');
        await flushPromises();

        await wrapper.setProps({
            data: windowData(true, [
                {
                    reference: 'IA-ABCDEFGH',
                    target: 'New project',
                    state: 'spent',
                    version: 1,
                    createdAt: new Date().toISOString(),
                    bindingId: 'binding-1',
                },
            ]),
        });

        expect(wrapper.find('input[readonly]').exists()).toBe(false);
        expect(wrapper.text()).toContain('This line was used');
        expect(wrapper.find('a[href="#binding-binding-1"]').exists()).toBe(
            true,
        );
    });

    it('reads each folder as project and environment, device, status, then last contact, and names Revoke by its device', () => {
        const wrapper = windowWith(true);
        const row = wrapper.find('#binding-binding-1');
        const text = row.text();

        expect(text.indexOf('Shop / Main')).toBeLessThan(text.indexOf('Owner laptop'));
        expect(text.indexOf('Owner laptop')).toBeLessThan(text.indexOf('Ready'));
        expect(text.indexOf('Ready')).toBeLessThan(text.indexOf('Not in contact yet'));
        expect(row.find('button[aria-label^="Revoke connection for Owner laptop"]').exists()).toBe(true);
    });

    it('says when no project is linked yet', () => {
        const data = windowData(true);
        const wrapper = mount(ConnectProjectWindow, {
            props: { data: { ...data, bindings: { ...data.bindings, rows: [] } } },
        });

        expect(wrapper.text()).toContain('No projects linked yet');
    });

    it('offers Start for an eligible driver with its command and names why another is unavailable', () => {
        const data = windowData(true);
        const [row] = data.bindings.rows;
        const wrapper = mount(ConnectProjectWindow, {
            props: {
                data: {
                    ...data,
                    bindings: {
                        ...data.bindings,
                        rows: [
                            {
                                ...row,
                                capabilities: [
                                    {
                                        driver: 'claude-code',
                                        label: 'Claude Code',
                                        canStart: true,
                                        startCommand: 'journal claude',
                                        unavailableReason: null,
                                    },
                                    {
                                        driver: 'codex',
                                        label: 'Codex',
                                        canStart: false,
                                        startCommand: 'journal codex',
                                        unavailableReason: 'Codex does not keep its hooks to one session yet.',
                                    },
                                ],
                            },
                        ],
                    },
                },
            },
        });
        const text = wrapper.find('#binding-binding-1').text();

        expect(text).toContain('journal claude');
        expect(text).toContain('Codex unavailable: Codex does not keep its hooks to one session yet.');
        expect(text).not.toContain('journal codex');
    });

    it('keeps the last list when the journal is unreachable, moves focus from Revoke to Retry and back to its row', async () => {
        type ReloadOptions = { onSuccess?: () => void; onFinish?: () => void };
        reload.mockImplementation((options: ReloadOptions) => options.onFinish?.());
        const wrapper = mount(ConnectProjectWindow, {
            props: { data: windowData(true) },
            attachTo: document.body,
        });
        const revoke = wrapper.find('button[aria-label^="Revoke connection for Owner laptop"]');
        (revoke.element as HTMLButtonElement).focus();

        window.dispatchEvent(new Event('focus'));
        await flushPromises();

        expect(wrapper.text()).toContain('Showing earlier results');
        expect(wrapper.text()).toContain('Shop / Main');
        expect(revoke.attributes('disabled')).toBeDefined();
        expect(document.activeElement?.textContent?.trim()).toBe('Retry');
        expect(wrapper.find('#binding-binding-1').text()).toContain('Ready');

        reload.mockImplementation((options: ReloadOptions) => {
            options.onSuccess?.();
            options.onFinish?.();
        });
        await button(wrapper, 'Retry').trigger('click');
        await flushPromises();

        expect(wrapper.text()).not.toContain('Showing earlier results');
        expect(wrapper.text()).toContain('The journal answered again; the list is up to date.');
        expect(document.activeElement?.id).toBe('binding-binding-1');
        wrapper.unmount();
        reload.mockReset();
    });

    it('gives focus back to Revoke when the dialog is cancelled', async () => {
        const wrapper = mount(ConnectProjectWindow, {
            props: { data: windowData(true) },
            attachTo: document.body,
            global: { stubs: { teleport: true } },
        });

        await button(wrapper, 'Revoke').trigger('click');
        await flushPromises();
        await button(wrapper, 'Cancel').trigger('click');
        await flushPromises();

        expect(destroy).not.toHaveBeenCalled();
        expect(document.activeElement?.getAttribute('aria-label')).toMatch(/^Revoke connection for Owner laptop/);
        wrapper.unmount();
    });

    it('says a revoke whose answer was lost is not confirmed, reads the page again and offers Retry', async () => {
        type DeleteOptions = { onFinish?: () => void };
        destroy.mockImplementationOnce((_url: string, options: DeleteOptions) => options.onFinish?.());
        const wrapper = await openedWindow();

        await button(wrapper, 'Revoke').trigger('click');
        await button(wrapper, 'Revoke connection').trigger('click');
        await flushPromises();

        expect(wrapper.text()).toContain('Revoke not confirmed: the journal did not answer.');
        expect(reload).toHaveBeenCalled();
        expect(button(wrapper, 'Retry revoke').exists()).toBe(true);
    });
});
