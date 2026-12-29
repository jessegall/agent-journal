<script setup lang="ts">
import { Link, router } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { translate } from "@shared/translate";
import type { SystemActionData, SystemPageData } from "@generated/types/artifacts";
import ScreenFrame from "../ScreenFrame.vue";
import SystemRules from "./SystemRules.vue";

/**
 * The page of a design system: where it is chosen, its rules with the yes to them, its colours, type and components.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    system: SystemPageData;
}>();

const RULES_SHOWN = 8;

// ----------[ State ]----------

const isWhole = ref(false);
const pending = ref(false);

// ----------[ Computed ]----------

const isCut = computed(() => props.system.rules.length > RULES_SHOWN);
const hasChanges = computed(() => props.system.rules.some((line) => line.change !== null));

const rules = computed(() =>
    isWhole.value || hasChanges.value ? props.system.rules : props.system.rules.slice(0, RULES_SHOWN),
);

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
    <div class="flex min-h-0 flex-1 flex-col overflow-auto" scroll-region data-system-overview>
        <div class="flex min-h-10 flex-none flex-wrap items-center gap-2 border-b border-line px-4 text-body text-text-2">
            <template v-if="system.newer">
                <span class="font-medium text-text" data-system-newer>{{ system.newer.note }}</span>
                <SecondaryButton type="button" :disabled="pending" data-use-version @click="take(system.newer)">
                    {{ system.newer.label }}
                </SecondaryButton>
            </template>
            <span v-else>{{ system.chosenLine }}</span>
            <span class="flex-1" />
            <span class="text-text-3">{{ system.versionLine }}</span>
        </div>
        <div class="grid gap-x-8 gap-y-6 p-4 @min-[900px]:grid-cols-[minmax(0,1fr)_320px]">
            <section class="flex min-w-0 flex-col gap-2" data-system-rules>
                <h2 class="m-0 flex items-baseline gap-3 text-body font-medium">
                    {{ translate("artifacts.frontend.system.rules") }}
                    <button
                        v-if="isCut && !hasChanges"
                        type="button"
                        class="text-small font-normal text-text-3 hover:text-text"
                        @click="isWhole = !isWhole"
                    >
                        {{
                            translate(
                                isWhole ? "artifacts.frontend.system.read_less" : "artifacts.frontend.system.read_all",
                            )
                        }}
                    </button>
                </h2>
                <SystemRules :lines="rules" />
                <div v-if="system.approve" class="flex flex-wrap items-center gap-3 pt-2">
                    <PrimaryButton type="button" :disabled="pending" data-use-rules @click="take(system.approve)">
                        {{ system.approve.label }}
                    </PrimaryButton>
                    <span class="text-small text-text-3">{{ system.approve.note }}</span>
                </div>
            </section>
            <div class="flex min-w-0 flex-col gap-6">
                <section v-if="system.gets.length > 0" data-system-gets>
                    <h2 class="m-0 mb-2 text-body font-medium">{{ translate("artifacts.frontend.system.agents_get") }}</h2>
                    <ul class="flex flex-col rounded-card border border-border-1">
                        <li
                            v-for="get in system.gets"
                            :key="get.title"
                            class="flex items-start gap-3 border-border-inner px-3.5 py-2.5 not-first:border-t"
                        >
                            <span class="w-3 shrink-0 font-semibold" :class="get.isGiven ? 'text-tone-good' : 'text-text-4'">
                                {{ get.isGiven ? "✓" : "–" }}
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block">{{ get.title }}</span>
                                <span class="block text-small text-text-3">{{ get.detail }}</span>
                            </span>
                            <span class="shrink-0 text-small text-text-3">{{ get.value }}</span>
                        </li>
                    </ul>
                </section>
                <section v-if="system.colours.length > 0" data-system-colours>
                    <h2 class="m-0 mb-2 text-body font-medium">
                        {{ translate("artifacts.frontend.system.colours") }}
                        <span class="text-text-3">{{ system.colours.length }}</span>
                    </h2>
                    <div class="grid grid-cols-2 gap-2">
                        <span v-for="swatch in system.colours" :key="swatch.name" class="flex min-w-0 items-center gap-2">
                            <span
                                class="size-6 shrink-0 rounded-control border border-border-1"
                                :style="{ backgroundColor: swatch.color }"
                                aria-hidden="true"
                            />
                            <span class="truncate text-small">{{ swatch.name }}</span>
                        </span>
                    </div>
                </section>
                <section v-if="system.fonts.length > 0" data-system-type>
                    <h2 class="m-0 mb-2 text-body font-medium">{{ translate("artifacts.frontend.system.type") }}</h2>
                    <p v-for="font in system.fonts" :key="font" class="m-0 truncate text-small text-text-3">{{ font }}</p>
                </section>
            </div>
        </div>
        <section class="p-4 pt-0" data-system-components>
            <h2 class="m-0 mb-2 text-body font-medium">
                {{ translate("artifacts.frontend.system.components") }}
                <span class="text-text-3">{{ system.parts.length }}</span>
            </h2>
            <div class="grid grid-cols-[repeat(auto-fill,minmax(220px,1fr))] gap-3">
                <div v-for="part in system.parts" :key="part.name" class="flex min-w-0 flex-col gap-1" data-system-part>
                    <div class="pointer-events-none flex h-36 overflow-hidden rounded-field border border-border-1">
                        <ScreenFrame v-if="part.frame" :frame="part.frame" is-lazy />
                        <span v-else class="m-auto text-small text-text-3">{{ part.line }}</span>
                    </div>
                    <Link :href="part.href" class="truncate text-small text-text hover:underline">{{ part.name }}</Link>
                </div>
            </div>
        </section>
    </div>
</template>
