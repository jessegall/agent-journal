<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed, inject } from "vue";
import type { IconName } from "@components/icon/Icon.vue";
import Icon from "@components/icon/Icon.vue";
import TabCount from "@components/tabs/TabCount.vue";
import IconButton from "@components/button/IconButton.vue";
import { tabsKey } from "@components/display/tabs";

/**
 * One tab of a Tabs list; a long label shrinks to an ellipsis, and the chosen tab is marked by a bottom line and is the
 * only tab stop. A closable tab shows a close button on hover, selection or focus, and closes on Delete, Backspace or a
 * middle click. A tab that is a page of its own is Inertia's Link to its address, prefetched on hover; a tab of the same
 * record selects only the props its page sends, for the visit and its prefetch alike.
 */
defineOptions({ inheritAttrs: false });
const props = defineProps<{
    id?: string;
    strip?: boolean;
    value: string;
    label: string;
    icon?: IconName;
    count?: number;
    closable?: boolean;
    bare?: boolean;
    href?: string;
    only?: string[];
}>();
const group = inject(tabsKey);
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

    // The tab fills the whole strip, so a click anywhere its hover shows opens it, not only on its name.
    return [
        "flex min-w-0 flex-1 cursor-pointer items-center gap-1.5 self-stretch pl-2.5 whitespace-nowrap",
        props.closable ? "" : "pr-2.5",
    ];
});

/**
 * A page's tab is a link that prefetches its page on hover; any other tab is a plain element that chooses itself.
 */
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

/**
 * A page's tab follows its link, which visits the tab's page; any other tab is chosen in place.
 */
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
        :class="
            strip
                ? [
                      'max-w-[220px] shrink-0 items-stretch border-r border-line text-small',
                      group?.active.value === value
                          ? 'bg-bg text-text shadow-[inset_0_-2px_0_var(--brand)]'
                          : 'text-text-2 hover:bg-hover',
                  ]
                : 'items-center'
        "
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
                <template v-if="count !== undefined">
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
                        :label="`Close ${label}`"
                        size="xs"
                        tabindex="-1"
                        @click="group?.close(value)"
                    />
                </slot>
            </span>
        </template>
    </div>
</template>
