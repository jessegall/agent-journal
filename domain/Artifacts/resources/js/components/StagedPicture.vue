<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import EmptyState from "@components/feedback/EmptyState.vue";
import { translate } from "@shared/translate";
import type { ShownScreenData } from "@generated/types/artifacts";
import InProgressVeil from "./InProgressVeil.vue";
import ScreenFrame from "./ScreenFrame.vue";

/**
 * The picture of the open screen, with Play over it when it can be played, or why there is no picture yet.
 */

// ----------[ Setup ]----------

defineProps<{
    screen: ShownScreenData;
    isFull: boolean;
    isPlayable: boolean;
}>();

const emit = defineEmits<{
    play: [];
}>();
</script>

<template>
    <InProgressVeil :key="screen.title" class="flex-1" :line="screen.inProgress">
        <template v-if="screen.frame">
            <div class="relative flex flex-col" :class="{ 'min-h-0 flex-1': isFull || screen.frame.height === null }">
                <ScreenFrame :frame="screen.frame" :fills="isFull" is-picture />
                <template v-if="isPlayable && !isFull">
                    <div class="pointer-events-none absolute inset-0">
                        <div class="sticky top-0 grid h-full max-h-[100cqh] place-items-center">
                            <PrimaryButton
                                size="large"
                                class="pointer-events-auto min-w-28 shadow-lg"
                                data-play-over
                                @click="emit('play')"
                            >
                                {{ translate("artifacts.frontend.play.button") }}
                            </PrimaryButton>
                        </div>
                    </div>
                </template>
            </div>
        </template>
        <template v-else>
            <EmptyState :title="screen.line ?? ''" role="status">
                <template v-if="screen.tryAgain" #actions>
                    <PageActionButton :action="screen.tryAgain" class="mt-3" />
                </template>
            </EmptyState>
        </template>
    </InProgressVeil>
</template>
