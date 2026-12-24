<script setup lang="ts">
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Icon from "@components/icon/Icon.vue";
import { translate } from "@shared/translate";

/**
 * Beside the only user: an invitation to add someone, with the three steps it takes.
 */

// ----------[ Setup ]----------

const emit = defineEmits<{
    add: [];
}>();

const STEPS = [
    { icon: "plus", text: translate("core.frontend.users.step_fill") },
    { icon: "link", text: translate("core.frontend.users.step_send") },
    { icon: "tick", text: translate("core.frontend.users.step_join") },
] as const;
</script>

<template>
    <section
        class="grid items-center gap-x-8 gap-y-5 rounded-card border border-dashed border-border-3 px-3.5 py-4.5 sm:col-span-2 sm:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)] sm:px-6 sm:py-5"
        data-invite-users
    >
        <div class="flex flex-col items-stretch gap-3 sm:items-start">
            <div>
                <h2 class="m-0 text-reader font-semibold text-text">{{ translate("core.frontend.users.only_you") }}</h2>
                <p class="m-0 text-body text-text-3">{{ translate("core.frontend.users.only_you_line") }}</p>
            </div>
            <PrimaryButton class="justify-center" @click="emit('add')">
                <Icon name="userplus" :size="14" />
                {{ translate("core.frontend.users.add") }}
            </PrimaryButton>
        </div>
        <ol class="m-0 flex list-none flex-col gap-3.5 p-0">
            <template v-for="(step, index) in STEPS" :key="step.icon">
                <li class="relative flex items-center gap-3">
                    <template v-if="index > 0">
                        <span
                            class="absolute -top-3 left-[16.5px] h-2.5 border-l-[1.5px] border-dashed border-border-3"
                            aria-hidden="true"
                        />
                    </template>
                    <span
                        class="inline-flex size-8.5 flex-none items-center justify-center rounded-full"
                        :class="
                            step.icon === 'tick'
                                ? 'bg-tone-good/15 text-tone-good'
                                : 'border-[1.5px] border-dashed border-border-3 text-text-3'
                        "
                    >
                        <Icon :name="step.icon" :size="13" />
                    </span>
                    <span class="text-body text-text">{{ step.text }}</span>
                </li>
            </template>
        </ol>
    </section>
</template>
