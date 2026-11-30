import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { PROJECT_HEADER, projectOfAddress } from '@/composables/useProject';
import { onPurge, protectVisitResponses } from '@/composables/protectedView';
import type { WindowSelection } from '@/generated/types/core';

export type WindowFields = Record<string, string | number | string[] | undefined>;
type WindowState = { fields: WindowFields; slots: Record<string, WindowFields> };
type StoredView = { active: string | null; instances: Record<string, WindowState>; appliedOpeningId: string | null };

const storageKey = 'journal.window-state';
const instancesByProp = new Map<string, string>();
const pathsByProp = new Map<string, string>();
const emptyView = (): StoredView => ({ active: null, instances: {}, appliedOpeningId: null });
const view = ref<StoredView>(emptyView());
const activeScope = ref('');
let activeProject: string | null = null;
const versions = new Map<string, number>();
const headerLimit = 4096;
const entryLimit = 8;

function save(): void {
    if (activeScope.value !== '') {
        sessionStorage.setItem(storageKey, JSON.stringify({ scope: activeScope.value, view: view.value }));
    }
}

function restore(scope: string): void {
    if (scope === activeScope.value) {
        return;
    }

    activeScope.value = scope;
    view.value = emptyView();
    versions.clear();

    try {
        const saved = JSON.parse(sessionStorage.getItem(storageKey) ?? 'null') as
            { scope: string; view: StoredView } | null;

        if (scope !== '' && saved?.scope === scope) {
            view.value = saved.view;
            return;
        }
    } catch {
        // Storage can contain an older format.
    }

    sessionStorage.removeItem(storageKey);
}

function instanceState(instance: string): WindowState {
    return view.value.instances[instance] ??= { fields: {}, slots: {} };
}

function merge(fields: WindowFields, changes: WindowFields): void {
    for (const [field, value] of Object.entries(changes)) {
        if (value === undefined || value === '') {
            delete fields[field];
            continue;
        }

        fields[field] = value;
    }
}

export function setWindowFields(instance: string, changes: WindowFields): void {
    if (Object.keys(changes).length === 0) {
        return;
    }

    view.value.active = instance;
    const fields = instanceState(instance).fields;
    const previous = filterIdentity(fields);
    merge(fields, changes);

    if (previous !== filterIdentity(fields)) {
        advance(instance);
    }

    save();
}

export function setSlotFields(instance: string, path: string, changes: WindowFields): void {
    view.value.active = instance;
    const fields = instanceState(instance).slots[path] ??= {};
    const previous = filterIdentity(fields);
    merge(fields, changes);

    if (previous !== filterIdentity(fields)) {
        advance(`${instance}:${path}`);
    }

    save();
}

export function windowFields(instance: string): WindowFields {
    return view.value.instances[instance]?.fields ?? {};
}

export function bindWindowProp(prop: string, instance: string, slot?: string): () => void {
    instancesByProp.set(prop, instance);

    if (slot !== undefined) {
        pathsByProp.set(prop, slot);
    }

    return () => {
        instancesByProp.delete(prop);
        pathsByProp.delete(prop);
    };
}

export function isWindowShown(prop: string): boolean {
    return instancesByProp.has(prop);
}

function advance(key: string): void {
    versions.set(key, (versions.get(key) ?? 0) + 1);
}

export function filterIdentity(fields: WindowFields): string {
    return JSON.stringify(Object.entries(fields).filter(
        ([key]) => key !== 'after' && key !== 'before',
    ).sort(([left], [right]) => left.localeCompare(right)));
}

export function windowIdentity(instance: string, path: string | null = null): string {
    const state = view.value.instances[instance];
    const slot = path === null ? null : `${instance}:${path}`;

    return JSON.stringify([
        activeScope.value,
        instance,
        versions.get(instance) ?? 0,
        filterIdentity(state?.fields ?? {}),
        slot,
        slot === null ? 0 : versions.get(slot) ?? 0,
        path === null ? '' : filterIdentity(state?.slots[path] ?? {}),
    ]);
}

export function propWindowIdentity(prop: string): string {
    const isInspector = prop === 'inspector' || prop === 'inspectorSections' || prop.startsWith('inspector_');
    const instance = instancesByProp.get(prop) ?? (isInspector ? 'inspector' : null);

    return instance === null ? activeScope.value : windowIdentity(instance, pathsByProp.get(prop) ?? null);
}

export function slotHostIdentity(instance: string): string {
    const fields = windowFields(instance);
    const record = Object.fromEntries(Object.entries(fields).filter(
        ([name]) => name === 'agent' || name === 'inbox' || name === 'session' || name === 'task'
            || name === 'plan' || name === 'document',
    ));

    return JSON.stringify([activeScope.value, instance, filterIdentity(record)]);
}

function encode(value: unknown): string {
    const bytes = new TextEncoder().encode(JSON.stringify(value));
    return btoa(String.fromCharCode(...bytes)).replaceAll('+', '-').replaceAll('/', '_').replace(/=+$/, '');
}

function headerEntries(only: string[]) {
    const addressed = only.map((prop) => instancesByProp.get(prop));
    const names = new Set([view.value.active, ...addressed, 'inspector']);

    return Array.from(names).flatMap((instance) => {
        if (typeof instance !== 'string') return [];

        const state = view.value.instances[instance];
        if (state === undefined) return [];

        const slots = Object.entries(state.slots).map(([path, fields]) => ({ path, fields }));
        return [{ instance, fields: state.fields, slots }];
    });
}

export function followWindowState(): void {
    protectVisitResponses(propWindowIdentity);

    router.on('before', (event) => {
        const project = event.detail.visit.headers[PROJECT_HEADER] ?? null;

        if (project !== activeProject) {
            return;
        }

        const entries = headerEntries(event.detail.visit.only);
        const encoded = encode(entries);

        if (entries.length > entryLimit || encoded.length > headerLimit) {
            return false;
        }

        if (view.value.active !== null) {
            event.detail.visit.headers['X-Journal-Active-Window'] = view.value.active;
        }

        if (entries.length > 0) {
            event.detail.visit.headers['X-Journal-Window-State'] = encoded;
        }
    });

    router.on('navigate', (event) => {
        const page = event.detail.page;
        const viewer = page.props.viewer as { id?: string } | undefined;
        const project = projectOfAddress(page.url);
        activeProject = project;
        restore(viewer?.id === undefined ? '' : JSON.stringify([viewer.id, project]));

        const selection = page.flash.windowSelection as WindowSelection | undefined;

        if (selection === undefined || view.value.appliedOpeningId === selection.openingId) {
            return;
        }

        view.value.appliedOpeningId = selection.openingId;
        setWindowFields(selection.instance, {
            [selection.field]: selection.value,
            agent: undefined,
            read: undefined,
        });
        const props = [...instancesByProp].filter(([, instance]) => instance === selection.instance).map(([prop]) => prop);
        queueMicrotask(() => router.reload({ only: props.length === 0 ? ['page'] : props }));
    });

    onPurge(() => {
        view.value = emptyView();
        versions.clear();
        sessionStorage.removeItem(storageKey);
    });
}
