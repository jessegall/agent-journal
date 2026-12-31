<script setup lang="ts">
import { computed, ref } from "vue";
import { router } from "@inertiajs/vue3";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import FloatingNotice from "@components/feedback/FloatingNotice.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import RichText from "@components/text/RichText.vue";
import { translate } from "@shared/translate";
import type { SystemActionData, SystemRulesData } from "@generated/types/artifacts";
import { diffBlocks } from "./diffBlocks";

/**
 * The rules of a design system as written text with its headings at the left, or what a newer version changed, and the
 * press that gives agents the rules, which stays in view.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    rules: SystemRulesData;
}>();

// ----------[ State ]----------

const view = ref<"changes" | "all">("changes");
const pending = ref(false);

// ----------[ Computed ]----------

const shown = computed(() => (props.rules.changes === null ? "all" : view.value));
const blocks = computed(() => diffBlocks(props.rules.changes?.lines ?? []));
const views = computed(() => [
    {
        value: "changes" as const,
        label: `${translate("artifacts.frontend.system.changes")} ${props.rules.changes?.count ?? 0}`,
    },
    { value: "all" as const, label: translate("artifacts.frontend.system.all_rules") },
]);

// ----------[ Methods ]----------

function take(action: SystemActionData): void {
    pending.value = true;

    router.post(
        action.href,
        { version: action.version },
        { preserveState: true, preserveScroll: true, onFinish: () => (pending.value = false) },
    );
}
</script>

<template>
    <div class="relative flex min-h-0 flex-1 flex-col" data-system-rules>
        <div class="grid min-h-0 flex-1 grid-cols-1 @min-[720px]:grid-cols-[208px_minmax(0,1fr)]">
            <nav
                class="hidden min-h-0 flex-col gap-px overflow-auto border-r border-line px-2 py-3.5 @min-[720px]:flex"
            >
                <template v-if="rules.state">
                    <p
                        class="m-0 mb-2.5 px-2 font-medium"
                        :class="rules.asks ? 'text-tone-warn' : 'text-tone-good'"
                        data-system-state
                    >
                        {{ rules.state }}
                    </p>
                </template>
                <template v-if="rules.changes">
                    <template v-for="item in views" :key="item.value">
                        <button
                            type="button"
                            class="min-h-7 rounded-control px-2 py-1 text-left text-text-2 hover:bg-hover"
                            :class="{ 'bg-sel font-medium text-text': view === item.value }"
                            :aria-pressed="view === item.value"
                            :data-system-view="item.value"
                            @click="view = item.value"
                        >
                            {{ item.label }}
                        </button>
                    </template>
                </template>
                <template v-if="shown === 'all'">
                    <template v-for="entry in rules.outline.filter((heading) => heading.level > 1)" :key="entry.anchor">
                        <a
                            :href="`#${entry.anchor}`"
                            class="min-h-7 rounded-control px-2 py-1 leading-snug text-text-2 hover:bg-hover"
                            :class="{ 'pl-5 text-text-3': entry.level > 2 }"
                        >
                            {{ entry.text }}
                        </a>
                    </template>
                </template>
            </nav>
            <div
                class="min-h-0 min-w-0 overflow-auto px-5 pt-5 pb-24 @min-[720px]:px-10 @min-[720px]:pt-8"
                scroll-region
            >
                <template v-if="rules.state">
                    <p
                        class="mt-0 mb-3.5 font-medium @min-[720px]:hidden"
                        :class="rules.asks ? 'text-tone-warn' : 'text-tone-good'"
                    >
                        {{ rules.state }}
                    </p>
                </template>
                <template v-if="rules.changes">
                    <div class="mb-5 @min-[720px]:hidden">
                        <SegmentedControl
                            v-model="view"
                            :label="translate('artifacts.frontend.system.rules')"
                            :items="views"
                        />
                    </div>
                </template>
                <template v-if="shown === 'all'">
                    <article class="max-w-180 text-editor">
                        <RichText :html="rules.html ?? ''" />
                    </article>
                </template>
                <template v-else-if="rules.changes">
                    <article class="max-w-180" data-system-changes>
                        <h1 class="m-0 text-stat font-semibold">{{ rules.changes.title }}</h1>
                        <ul class="mt-3.5 mb-6">
                            <li class="flex min-h-9 items-center border-t border-line">
                                <span class="flex-1">{{ translate("artifacts.frontend.system.rules") }}</span>
                                <span class="text-text-3">{{ rules.changes.summary }}</span>
                            </li>
                            <template v-for="colour in rules.changes.colours" :key="colour.name">
                                <li class="flex min-h-9 items-center gap-2 border-t border-line">
                                    <span class="min-w-0 flex-1 truncate">{{ colour.name }}</span>
                                    <i class="size-4.5 rounded-badge" :style="{ background: colour.before }" />
                                    <span class="font-mono text-meta text-text-3">{{ colour.before }}</span>
                                    <span class="text-text-3">→</span>
                                    <i class="size-4.5 rounded-badge" :style="{ background: colour.after }" />
                                    <span class="font-mono text-meta text-text-3">{{ colour.after }}</span>
                                </li>
                            </template>
                            <template v-for="component in rules.changes.components" :key="component.label">
                                <li class="flex min-h-9 items-center border-t border-line">
                                    <span class="flex-1">{{ component.label }}</span>
                                    <span class="text-text-3">{{ component.value }}</span>
                                </li>
                            </template>
                        </ul>
                        <template v-for="(block, at) in blocks" :key="at">
                            <template v-if="'same' in block">
                                <p class="my-3 text-small text-text-3">
                                    {{ translate("artifacts.frontend.system.same", { count: block.same }) }}
                                </p>
                            </template>
                            <template v-else-if="block.line.type === 'heading'">
                                <h3 class="mt-4 mb-1 text-empty font-semibold">
                                    {{ block.line.text }}
                                </h3>
                            </template>
                            <template v-else>
                                <p class="my-1 text-editor">
                                    <template v-if="block.line.type === 'item'"><span>•</span></template>
                                    <span
                                        class="rounded-badge px-1"
                                        :class="{
                                            'bg-tone-good/15': block.line.change === 'added',
                                            'bg-danger-soft line-through': block.line.change === 'removed',
                                        }"
                                        :data-change="block.line.change ?? undefined"
                                    >
                                        {{ block.line.text }}
                                    </span>
                                </p>
                            </template>
                        </template>
                    </article>
                </template>
            </div>
        </div>
        <template v-if="rules.action && rules.notice">
            <FloatingNotice :text="rules.notice">
                <PrimaryButton type="button" :disabled="pending" data-system-take @click="take(rules.action)">
                    {{ rules.action.label }}
                </PrimaryButton>
            </FloatingNotice>
        </template>
    </div>
</template>
