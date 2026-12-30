<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import Input from "@components/form/Input.vue";
import { translate } from "@shared/translate";
import { useCopy } from "@shared/useCopy";

/**
 * A link that was just made: the one time it can be copied or selected.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    link: string;
}>();

// ----------[ Composables ]----------

const { outcome, copy } = useCopy();
</script>

<template>
    <div class="flex flex-col gap-1.5" data-new-link>
        <p class="m-0 text-small text-text-3">{{ translate("artifacts.frontend.review.once") }}</p>
        <div class="flex items-center gap-2">
            <Input
                :model-value="props.link"
                readonly
                autocomplete="off"
                class="min-w-0 flex-1"
                :aria-label="translate('artifacts.frontend.review.link')"
                data-new-link-text
                @focus="(event: FocusEvent) => (event.target as HTMLInputElement).select()"
            />
            <SecondaryButton data-new-link-copy @click="copy(props.link)">
                {{
                    outcome === "copied"
                        ? translate("artifacts.frontend.review.copied")
                        : translate("artifacts.frontend.review.copy")
                }}
            </SecondaryButton>
        </div>
    </div>
</template>
