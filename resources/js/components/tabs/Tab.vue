<script setup lang="ts">
import { isActivationKey } from "@shared/isActivationKey";
import { Link } from "@inertiajs/vue3";
import { computed, inject } from "vue";
import type { IconName } from "@components/icon/Icon.vue";
import Icon from "@components/icon/Icon.vue";
import TabCount from "@components/tabs/TabCount.vue";
import CloseButton from "@components/button/CloseButton.vue";
import { tabsKey } from "@components/display/tabs";
import { translate } from "@shared/translate";

/**
 * One tab of a Tabs list: a long label ellipsized, the chosen tab underlined, closable by its button or Delete. A pill
 * tab is rounded with a background when chosen; alone it is a heading. In a reorderable list a pinned tab moves only
 * among the pinned ones, and a fixed tab keeps its place.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    id?: string;
    pill?: boolean;
    alone?: boolean;
    value: string;
    label: string;
    icon?: IconName;
    count?: number | null;
    closable?: boolean;
    bare?: boolean;
    href?: string;
    only?: string[];
    pinned?: boolean;
    fixed?: boolean;
}>();

defineOptions({
    inheritAttrs: false,
});

const PILL_COLORS = {
    idle: "text-text-2 hover:bg-hover hover:text-text",
    chosen: "bg-sel text-text",
    alone: "text-text hover:bg-hover",
};

const PILL_WIDTHS = {
    idle: "max-w-44",
    chosen: "max-w-[250px] font-medium",
    alone: "max-w-[250px] text-body font-semibold",
};

// ----------[ Composables ]----------

const group = inject(tabsKey);

// ----------[ Computed ]----------

const isChosen = computed(() => group?.active.value === props.value);
const isDraggable = computed(() => group?.isReorderable.value === true && !props.fixed);

const pillState = computed(() => {
    if (!isChosen.value) return "idle";

    return props.alone ? "alone" : "chosen";
});

const pillLook = computed(() => [
    "relative h-7 shrink-0 items-center text-field whitespace-nowrap transition-colors rounded-lg",
    PILL_COLORS[pillState.value],
]);

const pillButtonClass = computed(() => [
    "flex h-7 min-w-0 cursor-pointer items-center gap-2 rounded-lg px-2.5 outline-none focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-focus",
    PILL_WIDTHS[pillState.value],
    isChosen.value && props.closable ? "pr-1" : "",
]);

const pillCloseClass = computed(() => {
    if (isChosen.value) {
        return "flex h-7 items-center pr-1";
    }

    return "absolute top-0 right-0 flex h-7 w-[34px] rounded-r-[inherit] items-center justify-end bg-linear-to-r from-transparent to-hover to-30% pr-[7px] opacity-0 group-focus-within/tab:opacity-100 group-hover/tab:opacity-100";
});

const closeClass = computed(() => {
    if (props.pill) return pillCloseClass.value;

    return isChosen.value ? "opacity-100" : "opacity-0 group-focus-within/tab:opacity-100 group-hover/tab:opacity-100";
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

function press(event: KeyboardEvent): void {
    const step = { PageUp: -1 as const, PageDown: 1 as const }[event.key as "PageUp" | "PageDown"];

    if (step !== undefined && event.ctrlKey && event.shiftKey && isDraggable.value) {
        event.preventDefault();
        group?.moveBy(props.value, step);

        return;
    }

    if (props.closable && (event.key === "Delete" || event.key === "Backspace")) {
        event.preventDefault();
        group?.close(props.value);
    }

    if (isActivationKey(event)) {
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
        :class="[
            pill ? pillLook : 'items-center',
            isDraggable
                ? 'select-none [-webkit-touch-callout:none] data-tab-lifted:relative data-tab-lifted:z-10 data-tab-lifted:cursor-grabbing data-tab-lifted:rounded-lg data-tab-lifted:bg-raised data-tab-lifted:shadow-pop data-tab-lifted:ring-1 data-tab-lifted:ring-line data-tab-lifted:ring-inset data-tab-lifted:-translate-y-px'
                : '',
        ]"
        :data-tab-key="value"
        :data-tab-draggable="isDraggable ? '' : undefined"
        :data-tab-pinned="pinned ? '' : undefined"
        @dragstart="isDraggable && $event.preventDefault()"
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
            <span :class="closeClass" data-tab-close @click.stop>
                <slot name="close" :close="() => group?.close(value)">
                    <CloseButton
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
