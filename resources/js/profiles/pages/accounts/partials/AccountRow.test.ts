// @vitest-environment happy-dom
import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, reactive } from 'vue';

type SentForm = {
    submit: ReturnType<typeof vi.fn>;
    sent?: () => Record<string, unknown>;
    label?: string;
    errors: Record<string, string>;
};

const forms: SentForm[] = [];

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({ props: { drivers: declaredLooks } }),
    useForm: (fields: Record<string, unknown>) => {
        const form = reactive({
            ...fields,
            errors: {} as Record<string, string>,
            processing: false,
            sent: undefined as (() => Record<string, unknown>) | undefined,
            submit: vi.fn(),
            clearErrors() {
                form.errors = {};
            },
            transform(make: () => Record<string, unknown>) {
                form.sent = make;
                return form;
            },
            optimistic() {
                return form;
            },
        });
        forms.push(form as unknown as SentForm);

        return form;
    },
    Link: { template: '<a><slot /></a>' },
}));
vi.mock('@generated/routes/accounts', () => ({
    recheck: ({ account }: { account: string }) => ({
        url: `/accounts/${account}/recheck`,
        method: 'post',
    }),
    accountStart: ({ session }: { session: string }) => ({
        url: `/starts/${session}`,
    }),
    startDefaults: ({ account }: { account: string }) => ({
        url: `/accounts/${account}/start-defaults`,
        method: 'post',
    }),
    rename: ({ account }: { account: string }) => ({
        url: `/accounts/${account}/name`,
        method: 'put',
    }),
    remove: ({ account }: { account: string }) => ({
        url: `/accounts/${account}`,
        method: 'delete',
    }),
    retryCleanup: ({ account }: { account: string }) => ({
        url: `/accounts/${account}/cleanup`,
        method: 'post',
    }),
}));
vi.mock('@library/usePageChanges', () => ({
    formSendingHooks: () => ({
        onStart: () => undefined,
        onFinish: () => undefined,
    }),
}));

import type {
    AccountRowData,
    AccountUsageWindowData,
    SignInMethodData,
} from '@generated/types/accounts';
import AccountRow from './AccountRow.vue';
import { declaredLooks } from '@library/testing/driverLooks';

const subscription: SignInMethodData = {
    method: 'oauth',
    isSecret: false,
    secretSource: null,
    billingNote: 'Your Claude subscription pays for what agents use.',
    title: 'Sign in with ChatGPT',
    description:
        "Enter a short code on OpenAI's site. The rest happens by itself.",
    billingLabel: 'Subscription',
};

function account(overrides: Partial<AccountRowData> = {}): AccountRowData {
    return {
        id: 'acc-1',
        driver: 'codex',
        label: 'jesse@example.com',
        signIn: subscription,
        status: 'authenticated',
        identity: null,
        workspace: null,
        isActive: false,
        isStartDefault: false,
        startModel: null,
        startEffort: null,
        runningCount: 0,
        checkedAt: null,
        expiresAt: null,
        cleanupProblem: null,
        awaitsCleanupRetry: false,
        isHeldForCheck: false,
        isCheckInconclusive: false,
        nameRevision: 0,
        recentStarts: [],
        ...overrides,
    };
}

function row(props: { account?: AccountRowData } = {}) {
    return mount(AccountRow, {
        attachTo: document.body,
        global: { stubs: { teleport: true } },
        props: {
            account: props.account ?? account(),
            now: new Date('2026-11-21T12:00:00Z'),
        },
    });
}

const week: AccountUsageWindowData = {
    limitId: 'claude',
    slot: 'seven_day',
    usedPercent: 42,
    windowMinutes: null,
    resetsAt: '2026-11-23T10:00:00Z',
    observedAt: '2026-11-21T11:00:00Z',
};
const fiveHours: AccountUsageWindowData = {
    ...week,
    slot: 'five_hour',
    usedPercent: 17,
    resetsAt: '2026-11-21T15:00:00Z',
};

function usageLineOf(shown: ReturnType<typeof row>): string | undefined {
    return shown
        .findAll('li > div > span')
        .map((found) => found.text())
        .find((text) => / used|Est\. |Latest thread/.test(text));
}

async function openSettings(shown: ReturnType<typeof row>): Promise<void> {
    await shown
        .find('[aria-label="Settings of jesse@example.com"]')
        .trigger('click');
    await flushPromises();
}

/** The form that sent the account's new-chat defaults, once one was sent. */
function startDefaultsForm(): SentForm | undefined {
    return forms.find((form) =>
        form.submit.mock.calls.some(
            ([route]) => route.url === '/accounts/acc-1/start-defaults',
        ),
    );
}

function button(shown: ReturnType<typeof row>, text: string) {
    return shown.findAll('button').find((found) => found.text() === text);
}

afterEach(() => {
    forms.length = 0;
    document.body.innerHTML = '';
});

describe('an account row', () => {
    it('reads its driver, what it bills, its state and whether new chats start on it in one line under its name', () => {
        const line = row({ account: account({ isStartDefault: true }) }).find(
            'li > div > div',
        );

        expect(line.text()).toContain('Codex subscription');
        expect(line.text()).toContain('default for new starts');
        expect(line.text()).toContain('Signed in');
        expect(row().find('li > div > div').text()).not.toContain(
            'default for new starts',
        );
    });

    it('reads usage as term and value pairs with zoned times and no live announcements', async () => {
        const shown = row({
            account: account({ usage: { windows: [fiveHours, week] } }),
        });
        await openSettings(shown);
        const usage = document.querySelector('[aria-label="Usage"]')!;

        expect(usage.querySelector('[aria-live], [role="status"]')).toBeNull();
        const terms = [...usage.querySelectorAll('dt')].map((term) =>
            term.textContent?.trim(),
        );
        expect(terms).toEqual(expect.arrayContaining(['Week', '5-hour']));
        const value = usage.querySelector('dd')?.textContent ?? '';
        expect(value).toMatch(/used, resets .+, observed .+/);
        expect(value).toMatch(/UTC|GMT|[A-Z]{3,4}/);
    });

    it('offers Recheck once the check could not tell, and only then', async () => {
        const held = row({ account: account({ isHeldForCheck: true }) });
        expect(held.text()).toContain(
            'Agents cannot start with it until the check ends.',
        );
        expect(held.text()).not.toContain('Recheck');
        held.unmount();

        const pending = row({
            account: account({
                isHeldForCheck: true,
                isCheckInconclusive: true,
            }),
        });
        expect(pending.text()).toContain('Verification pending');
        const recheckButton = pending
            .findAll('button')
            .find((candidate) => candidate.text() === 'Recheck');
        await recheckButton!.trigger('click');
        expect(
            forms.some((form) =>
                form.submit.mock.calls.some(
                    ([route]) => route.url === '/accounts/acc-1/recheck',
                ),
            ),
        ).toBe(true);
        pending.unmount();
    });

    it('reads Checking while a renewal that did not finish waits for its check', () => {
        const view = row({ account: account({ isHeldForCheck: true }) });

        expect(view.text()).toContain('Checking');
        expect(view.text()).not.toMatch(/StateSigned in|·Signed in/);
        view.unmount();
    });

    it('never repeats who it is signed in as under its name', () => {
        const shown = row({
            account: account({ label: 'Work', identity: 'jesse@example.com' }),
        });

        expect(shown.find('li > div').text()).not.toContain(
            'jesse@example.com',
        );
    });

    it('shows the expiry on the line under its name, so its buttons keep their room', () => {
        const shown = row({
            account: account({ expiresAt: '2026-12-01T00:00:00Z' }),
        });

        expect(shown.find('li > div > div').text()).toContain('Expires');
    });

    it('opens its settings tip to the left of the button, inside the card, with a pointer', () => {
        const tip = row().find('[role="tooltip"]');

        expect(tip.classes()).toContain('right-full');
        expect(tip.find('[aria-hidden="true"]').exists()).toBe(true);
    });

    it('has one settings button and no other icon actions', () => {
        const labels = row()
            .findAll('li [aria-label]')
            .filter((found) => found.element.closest('[role="dialog"]') === null)
            .map((found) => found.attributes('aria-label'));

        expect(labels).toEqual(['Settings of jesse@example.com']);
    });
});

describe('the settings dialog', () => {
    it('opens from a click anywhere on the row, but not from a button inside it', async () => {
        const shown = row({
            account: account({
                isHeldForCheck: true,
                isCheckInconclusive: true,
            }),
        });

        await button(shown, 'Recheck')?.trigger('click');
        await flushPromises();
        expect(shown.find('[role="dialog"]').exists()).toBe(false);

        await shown.find('[data-account-row]').trigger('click');
        await flushPromises();
        expect(shown.find('[role="dialog"]').exists()).toBe(true);

        await shown.find('[role="dialog"] h2').trigger('click');
        await flushPromises();
        expect(shown.find('[role="dialog"]').exists()).toBe(true);
        shown.unmount();
    });

    it('shows the facts the row leaves out', async () => {
        const shown = row({
            account: account({
                identity: 'jesse@example.com',
                workspace: 'Team Acme',
                runningCount: 3,
            }),
        });
        await openSettings(shown);

        expect(shown.text()).toContain('Sign in with ChatGPT');
        expect(shown.text()).toContain('Signed in as');
        expect(shown.text()).toContain('WorkspaceTeam Acme');
        expect(shown.text()).toContain('Running now3 agents');
    });

    it('renames: Save shows inside the field only for a changed name, and Enter saves it', async () => {
        const shown = row();
        await openSettings(shown);

        expect(button(shown, 'Save')).toBeUndefined();

        const naming = forms.find((form) => form.label === 'jesse@example.com');
        naming!.label = 'Work account';
        await flushPromises();

        expect(button(shown, 'Save')).toBeDefined();

        await shown.find('form').trigger('submit');

        expect(naming!.submit).toHaveBeenCalledTimes(1);
    });

    it('shows why the journal refused a default', async () => {
        const shown = row();
        await openSettings(shown);

        await shown.get('[data-start-default]').trigger('click');
        startDefaultsForm()!.errors.command =
            'Codex offers no model named gpt-9.';
        await flushPromises();

        expect(shown.text()).toContain('Codex offers no model named gpt-9.');
    });

    it('puts the saved name back on Escape and keeps the dialog open', async () => {
        const shown = row();
        await openSettings(shown);
        const naming = forms.find((form) => form.label === 'jesse@example.com');
        naming!.label = 'Work account';
        await flushPromises();

        await shown.find('input').trigger('keydown', { key: 'Escape' });

        expect(naming!.label).toBe('jesse@example.com');
        expect(shown.emitted('close')).toBeUndefined();
    });

    it('opens without taking the focus into the name', async () => {
        const shown = row();
        await openSettings(shown);

        expect(document.activeElement).not.toBe(shown.find('input').element);
    });

    it('keeps the host refusal under the name field', async () => {
        const shown = row();
        await openSettings(shown);
        const naming = forms.find((form) => form.label === 'jesse@example.com');
        naming!.errors = { label: "A name can't have a slash in it." };
        await flushPromises();

        expect(shown.text()).toContain("A name can't have a slash in it.");
    });

    it('makes another account the default for new starts, and says so for the default one', async () => {
        const other = row();
        await openSettings(other);
        expect(other.get('[data-start-default-line]').text()).toBe(
            'New starts run on another account.',
        );

        await other.get('[data-start-default]').trigger('click');

        expect(startDefaultsForm()!.sent!()).toEqual({
            isDefault: true,
            model: null,
            effort: null,
        });

        const chosen = row({ account: account({ isStartDefault: true }) });
        await openSettings(chosen);

        expect(chosen.get('[data-start-default]').attributes('aria-checked')).toBe(
            'true',
        );
        expect(
            chosen.get('[data-start-default]').attributes('disabled'),
        ).toBeDefined();
        expect(chosen.get('[data-start-default-line]').text()).toBe(
            'New starts run on this account.',
        );
    });

    it('cannot make an account that must sign in again the default', async () => {
        const signedOut = row({
            account: account({ status: 'unauthenticated' }),
        });
        await openSettings(signedOut);

        expect(
            signedOut.get('[data-start-default]').attributes('disabled'),
        ).toBeDefined();
        expect(signedOut.get('[data-start-default-line]').text()).toBe(
            'Sign in first.',
        );
    });

    it("sends the model and effort new chats run on it, from its driver's own", async () => {
        const shown = row({
            account: account({ startModel: null, startEffort: 'high' }),
        });
        await openSettings(shown);

        await shown.get('button[data-start-model]').trigger('click');
        const list = shown
            .get('button[data-start-model]')
            .attributes('aria-controls');
        await shown
            .findAll(`#${list} [role="option"]`)
            .find((option) => option.text() === 'gpt-6.1-terra')!
            .trigger('click');

        expect(startDefaultsForm()!.sent!()).toEqual({
            isDefault: false,
            model: 'gpt-6.1-terra',
            effort: 'high',
        });
    });

    it('asks inside the same dialog before it removes, with Back focused', async () => {
        const shown = row({ account: account({ runningCount: 2 }) });
        await openSettings(shown);
        await button(shown, 'Remove account')!.trigger('click');
        await flushPromises();

        expect(shown.text()).toContain(
            '2 agents are still using it; it goes away when they finish.',
        );
        expect(document.activeElement?.textContent?.trim()).toBe('Back');
        expect(forms.every((form) => form.submit.mock.calls.length === 0)).toBe(
            true,
        );

        expect(shown.text()).toContain('Remove this account?');

        await button(shown, 'Remove account')!.trigger('click');

        expect(forms.some((form) => form.submit.mock.calls.length === 1)).toBe(
            true,
        );
    });

    it('shows how many agents still run while a removed account drains, and Back keeps it', async () => {
        const draining = row({
            account: account({
                status: 'removing',
                runningCount: 2,
                isStartDefault: true,
            }),
        });
        expect(draining.text()).toContain('Removing');
        expect(draining.text()).toContain('2 agents still running');
        expect(draining.text()).not.toContain('default for new starts');
        draining.unmount();

        const kept = row({ account: account({}) });
        await openSettings(kept);
        await button(kept, 'Remove account')!.trigger('click');
        await flushPromises();
        await button(kept, 'Back')!.trigger('click');

        expect(kept.text()).not.toContain('Remove this account?');
        expect(forms.every((form) => form.submit.mock.calls.length === 0)).toBe(
            true,
        );
    });

    it('keeps a refused removal on the row after its dialog closed', async () => {
        const shown = row({ account: account({}) });
        await openSettings(shown);
        await button(shown, 'Remove account')!.trigger('click');
        await flushPromises();
        await button(shown, 'Remove account')!.trigger('click');
        const sent = forms.find((form) => form.submit.mock.calls.length === 1)!;

        sent.submit.mock.calls[0][1].onError({
            command: 'The account is still signing in.',
        });
        await flushPromises();

        expect(shown.find('[role="alert"]').text()).toBe(
            'The account is still signing in.',
        );
    });

    it('offers the way back first for an account that must sign in again', async () => {
        const shown = row({ account: account({ status: 'unauthenticated' }) });
        await openSettings(shown);
        await button(shown, 'Sign in again')!.trigger('click');

        expect(shown.emitted('signInAgain')).toHaveLength(1);
    });

    it('shows one Week line for an account with both windows and both windows in settings', async () => {
        const shown = row({
            account: account({ usage: { windows: [fiveHours, week] } }),
        });

        expect(usageLineOf(shown)).toMatch(/^Week 42% used, resets \S+$/);
        await openSettings(shown);
        const usage = document.querySelector('[aria-label="Usage"]');

        expect(usage?.textContent).toContain('Week');
        expect(usage?.textContent).toContain('42% used, resets');
        expect(usage?.textContent).toContain('5-hour');
        expect(usage?.textContent).toContain('17% used, resets');
    });

    it('shows the five-hour line for an account with only that window', () => {
        const shown = row({
            account: account({ usage: { windows: [fiveHours] } }),
        });

        expect(usageLineOf(shown)).toMatch(/^5-hour 17% used, resets /);
    });

    it('shows no usage line and no usage part for an account without a reading', async () => {
        const shown = row();

        expect(usageLineOf(shown)).toBeUndefined();
        await openSettings(shown);

        expect(document.querySelector('[aria-label="Usage"]')).toBeNull();
    });

    it('shows a positive cost below a cent as less than a cent', () => {
        const shown = row({
            account: account({
                usage: {
                    windows: [],
                    monthCost: {
                        usd: '0.004000000000',
                        observations: 2,
                        monthStart: '2026-11-01T00:00:00+00:00',
                        lastObservedAt: '2026-11-21T10:00:00+00:00',
                    },
                },
            }),
        });

        expect(usageLineOf(shown)).toBe('Est. < $0.01 this month');
    });
});

describe('usage on an open page', () => {
    it('drops a window from the row line once the clock passes its reset, without a reload', async () => {
        const shown = row({
            account: account({ usage: { windows: [fiveHours, week] } }),
        });

        expect(usageLineOf(shown)).toMatch(/^Week 42% used/);

        await shown.setProps({ now: new Date('2026-11-23T11:00:00Z') });

        expect(usageLineOf(shown)).toBeUndefined();
    });

    it('gives the same account in two windows two name fields of their own', async () => {
        const props = {
            account: account(),
            now: new Date('2026-11-21T12:00:00Z'),
        };
        const both = mount(
            defineComponent({
                setup: () => () =>
                    h('ul', [h(AccountRow, props), h(AccountRow, props)]),
            }),
            { attachTo: document.body },
        );
        for (const settings of both.findAll(
            '[aria-label="Settings of jesse@example.com"]',
        )) {
            await settings.trigger('click');
        }
        await flushPromises();

        const ids = [
            ...document.querySelectorAll<HTMLInputElement>(
                '[id^="account-name-"]',
            ),
        ].map((field) => field.id);
        expect(ids).toHaveLength(2);
        expect(new Set(ids).size).toBe(2);
        both.unmount();
    });

    it('keeps the open settings, a typed name and the focus when the account changes', async () => {
        const shown = row();
        await openSettings(shown);
        const field = document.querySelector<HTMLInputElement>(
            '[id^="account-name-"]',
        )!;
        const naming = forms.find((form) => form.label === 'jesse@example.com');
        naming!.label = 'Typed name';
        field.focus();
        await flushPromises();

        await shown.setProps({
            account: account({ usage: { windows: [week] } }),
        });
        await flushPromises();

        expect(document.querySelector('[role="dialog"]')).not.toBeNull();
        expect(naming!.label).toBe('Typed name');
        expect(document.activeElement).toBe(field);
        expect(document.querySelector('[aria-label="Usage"]')).not.toBeNull();
    });
});
