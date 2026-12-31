<script setup lang="ts">
import { computed, ref } from "vue";
import { router } from "@inertiajs/vue3";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import FloatingNotice from "@components/feedback/FloatingNotice.vue";
import SegmentedControl from "@components/tabs/SegmentedControl.vue";
import RichText from "@components/text/RichText.vue";
import { translate } from "@shared/translate";
import type { SystemActionData, SystemRulesData, SystemStandingData } from "@generated/types/artifacts";
import SystemRulesChanges from "./SystemRulesChanges.vue";

/**
 * The rules of a design system as written text with its headings at the left, or what a newer version changed, and the
 * press that gives agents the rules, which stays in view.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    rules: SystemRulesData;
    standing: SystemStandingData;
}>();

// ----------[ State ]----------

const view = ref<"changes" | "all">("changes");
const pending = ref(false);

// ----------[ Computed ]----------

const shown = computed(() => (props.standing.changes === null ? "all" : view.value));

const views = computed(() => [
    {
        value: "changes" as const,
        label: `${translate("artifacts.frontend.system.changes")} ${props.standing.changes?.count ?? 0}`,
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
                <template v-if="standing.state">
                    <p
                        class="m-0 mb-2.5 px-2 font-medium"
                        :class="standing.asks ? 'text-tone-warn' : 'text-tone-good'"
                        data-system-state
                    >
                        {{ standing.state }}
                    </p>
                </template>
                <template v-if="standing.changes">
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
                <template v-if="standing.state">
                    <p
                        class="mt-0 mb-3.5 font-medium @min-[720px]:hidden"
                        :class="standing.asks ? 'text-tone-warn' : 'text-tone-good'"
                    >
                        {{ standing.state }}
                    </p>
                </template>
                <template v-if="standing.changes">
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
                <template v-else-if="standing.changes">
                    <SystemRulesChanges :changes="standing.changes" />
                </template>
            </div>
        </div>
        <template v-if="standing.action && standing.notice">
            <FloatingNotice :text="standing.notice">
                <PrimaryButton type="button" :disabled="pending" data-system-take @click="take(standing.action)">
                    {{ standing.action.label }}
                </PrimaryButton>
            </FloatingNotice>
        </template>
    </div>
</template>
