import { defineAsyncComponent } from 'vue';
import type { Component } from 'vue';

// Every owner offers its Home windows in its exports/home folder, a file per window named after the window's key
// (tasks.list is TasksList.ts), so Home finds them without importing any domain.
const windows = import.meta.glob<{ default: Component }>([
    '../../../domain/*/resources/js/exports/home/*.ts',
    '../*/exports/home/*.ts',
]);

const byName = new Map(
    Object.entries(windows).map(([path, load]) => [path.split('/').pop()?.replace(/\.ts$/, '') ?? '', load]),
);

function fileNameOf(windowKey: string): string {
    return windowKey
        .split(/[.-]/)
        .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
        .join('');
}

const made = new Map<string, Component>();

/**
 * The component that draws the Home window of this key, made once, or none when no owner offers it.
 */
export function homeWindowComponent(windowKey: string): Component | null {
    const load = byName.get(fileNameOf(windowKey));

    if (load === undefined) {
        return null;
    }

    const component = made.get(windowKey) ?? defineAsyncComponent(async () => (await load()).default);
    made.set(windowKey, component);

    return component;
}
