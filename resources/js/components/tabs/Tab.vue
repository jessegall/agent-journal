<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed, inject } from "vue";
import type { IconName } from "@components/icon/Icon.vue";
import Icon from "@components/icon/Icon.vue";
import TabCount from "@components/tabs/TabCount.vue";
import IconButton from "@components/button/IconButton.vue";
import { tabsKey } from "@components/display/tabs";
import { translate } from "@shared/translate";

/**
 * One tab of a Tabs list: a long label ellipsized, the chosen tab underlined and the only tab stop; a closable tab
 * closes on its button, Delete, Backspace or a middle click. A page tab is a prefetched Link; a tab of the same record
 * selects only the props its page sends.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    id?: string;
    strip?: boolean;
    value: string;
    label: string;
    icon?: IconName;
    count?: number | null;
    closable?: boolean;
    bare?: boolean;
    href?: string;
    only?: string[];
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const group = inject(tabsKey);

// ----------[ Computed ]----------

const stripLook = computed(() => {
    const state =
        group?.active.value === props.value
            ? "bg-bg text-text shadow-[inset_0_-2px_0_var(--brand)]"
            : "text-text-2 hover:bg-hover";

    return ["max-w-[220px] shrink-0 items-stretch border-r border-line text-small", state];
});

const look = computed(() => {
    if (group?.active.value !== props.value) {
        return "text-text-3 hover:text-text-2";
    }

    const underline =
        group.line.value === "brand"
            ? "shadow-[inset_0_-1px_0_var(--brand)]"
            : "shadow-[inset_0_-1px_0_var(--border-3)]";

    return ["text-text", underline];
});

const buttonClass = computed(() => {
    if (!props.bare) {
        return [
            "group/tab inline-flex shrink cursor-pointer items-center gap-1.5 py-[7px] text-badge tracking-[0.03em] transition-colors duration-(--duration-hover) focus-visible:outline-2 focus-visible:-outline-offset-1 focus-visible:outline-focus",
            { "min-w-14": group?.hasLeastWidth.value },
            look.value,
        ];
    }

    if (!props.strip) {
        return undefined;
    }

    return [
        "flex min-w-0 flex-1 cursor-pointer items-center gap-1.5 self-stretch pl-2.5 whitespace-nowrap",
        props.closable ? "" : "pr-2.5",
    ];
});

const linkOptions = computed(() =>
    props.href === undefined
        ? {}
        : {
              href: props.href,
              prefetch: true,
              only: props.only,
              preserveScroll: true,
              preserveState: group?.keepsPageState.value ?? false,
          },
);

// ----------[ Methods ]----------

function startDrag(event: DragEvent): void {
    if (group === undefined || !group.isReorderable.value) {
        event.preventDefault();

        return;
    }

    group.dragged.value = props.value;
    event.dataTransfer?.setData("text/plain", props.value);
}

function allowDrop(event: DragEvent): void {
    if (group?.dragged.value !== null && group?.dragged.value !== undefined) {
        event.preventDefault();
    }
}

function dropOn(event: DragEvent): void {
    const tab = event.currentTarget as HTMLElement;
    const bounds = tab.getBoundingClientRect();
    const isLeftHalf = event.clientX < bounds.left + bounds.width / 2;
    const next = tab.nextElementSibling?.getAttribute("data-tab-key") ?? null;

    event.preventDefault();
    group?.drop(isLeftHalf ? props.value : next);
}

function endDrag(): void {
    if (group !== undefined) {
        group.dragged.value = null;
    }
}

function press(event: KeyboardEvent): void {
    if (props.closable && (event.key === "Delete" || event.key === "Backspace")) {
        event.preventDefault();
        group?.close(props.value);
    }

    if (event.key === "Enter" || event.key === " ") {
        event.preventDefault();
        choose(event);
    }
}

function choose(event: KeyboardEvent): void {
    if (props.href !== undefined) {
        (event.currentTarget as HTMLElement).click();

        return;
    }

    group?.select(props.value);
}

function middleClick(event: MouseEvent): void {
    if (props.closable && event.button === 1) {
        group?.close(props.value);
    }
}
</script>

<template>
    <div
        class="group/tab inline-flex"
        :class="strip ? stripLook : 'items-center'"
        :data-tab-key="value"
        :draggable="group?.isReorderable.value ? 'true' : undefined"
        @dragstart="startDrag"
        @dragover="allowDrop"
        @drop="dropOn"
        @dragend="endDrag"
    >
        <component
            :is="href === undefined ? 'div' : Link"
            v-bind="{ ...linkOptions, ...$attrs }"
            :id="id ?? group?.tabId(value)"
            role="tab"
            :aria-selected="group?.active.value === value"
            :aria-controls="bare ? undefined : group?.panelId(value)"
            :tabindex="group?.active.value === value ? 0 : -1"
            :class="buttonClass"
            @click="group?.select(value)"
            @auxclick="middleClick"
            @keydown="press"
        >
            <slot>
                <template v-if="icon">
                    <Icon :name="icon" size="sm" />
                </template>
                <span class="min-w-0 truncate">{{ label }}</span>
                <template v-if="typeof count === 'number'">
                    <TabCount :count="count" />
                </template>
            </slot>
        </component>
        <template v-if="closable">
            <span
                :class="[
                    group?.active.value === value
                        ? 'opacity-100'
                        : 'opacity-0 group-focus-within/tab:opacity-100 group-hover/tab:opacity-100',
                    strip ? 'flex items-center pr-2.5 pl-1.5' : '',
                ]"
                @click.stop
            >
                <slot name="close" :close="() => group?.close(value)">
                    <IconButton
                        icon="close"
                        :label="translate('core.frontend.tabs.close', { label })"
                        size="xs"
                        tabindex="-1"
                        @click="group?.close(value)"
                    />
                </slot>
            </span>
        </template>
    </div>
</template>
