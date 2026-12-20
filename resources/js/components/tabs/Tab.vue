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
 * One tab of a Tabs list: a long label ellipsized, the chosen tab underlined, closable by its button or Delete. A pill
 * tab is rounded with a background when chosen; alone it is a heading, and compact it shows its label only when chosen.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    id?: string;
    pill?: boolean;
    alone?: boolean;
    compact?: boolean;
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

const isChosen = computed(() => group?.active.value === props.value);

const pillLook = computed(() => {
    const state = isChosen.value && !props.alone ? "bg-sel text-text" : "text-text-2 hover:bg-hover hover:text-text";
    const chosen = isChosen.value && props.alone ? "text-text" : "";

    const shape = props.compact ? "rounded-full" : "rounded-lg";

    return ["relative h-7 shrink-0 items-center text-field whitespace-nowrap transition-colors", shape, state, chosen];
});

const pillButtonClass = computed(() => [
    "flex h-7 min-w-0 cursor-pointer items-center gap-2 outline-none focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus",
    props.compact ? "min-w-7 justify-center gap-1.5 rounded-full px-[9px]" : "rounded-lg px-2.5",
    isChosen.value && !props.alone ? "max-w-[250px] font-medium" : "max-w-44",
    isChosen.value && props.alone ? "max-w-[250px] text-body font-semibold" : "",
    isChosen.value && props.closable ? "pr-1" : "",
]);

const pillCloseClass = computed(() => {
    if (isChosen.value) {
        return "flex h-7 items-center pr-1";
    }

    return "absolute top-0 right-0 flex h-7 w-[34px] rounded-r-[inherit] items-center justify-end bg-linear-to-r from-transparent to-hover to-30% pr-[7px] opacity-0 group-focus-within/tab:opacity-100 group-hover/tab:opacity-100";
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

    return props.pill ? pillButtonClass.value : undefined;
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
        :class="pill ? pillLook : 'items-center'"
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
            :aria-label="compact ? label : undefined"
            :title="compact ? label : undefined"
            :class="buttonClass"
            @click="group?.select(value)"
            @auxclick="middleClick"
            @keydown="press"
        >
            <slot>
                <template v-if="icon">
                    <Icon :name="icon" size="sm" />
                </template>
                <template v-if="!compact || isChosen">
                    <span class="min-w-0 truncate">{{ label }}</span>
                </template>
                <template v-if="typeof count === 'number'">
                    <TabCount :count="count" />
                </template>
            </slot>
        </component>
        <template v-if="closable">
            <span
                :class="
                    pill
                        ? pillCloseClass
                        : isChosen
                          ? 'opacity-100'
                          : 'opacity-0 group-focus-within/tab:opacity-100 group-hover/tab:opacity-100'
                "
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
