<script setup lang="ts">
import { ref } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import type { ArtifactReviewData } from "@generated/types/artifacts";
import type { PageActionData } from "@generated/types/core";
import { translate } from "@shared/translate";
import { useHostedActions } from "@shared/usePageActions";

/**
 * That links are not turned on, why they cannot be, or the press that turns them on.
 */

// ----------[ Setup ]----------

defineProps<{
    review: ArtifactReviewData;
}>();

// ----------[ State ]----------

const isTurningOn = ref(false);

// ----------[ Composables ]----------

const { choose } = useHostedActions();

// ----------[ Methods ]----------

function turnOn(action: PageActionData): void {
    isTurningOn.value = true;
    choose(action, () => (isTurningOn.value = false));
}
</script>

<template>
    <p class="m-0 text-text-2" data-links-off>
        {{ review.offReason ?? translate("artifacts.frontend.review.off") }}
    </p>
    <template v-if="review.turnOn">
        <PrimaryButton class="self-start" :pending="isTurningOn" data-links-turn-on @click="turnOn(review.turnOn)">
            {{
                isTurningOn
                    ? translate("artifacts.frontend.review.turning_on")
                    : translate("artifacts.frontend.review.turn_on")
            }}
        </PrimaryButton>
    </template>
</template>
