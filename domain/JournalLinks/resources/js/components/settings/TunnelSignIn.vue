<script setup lang="ts">
import { computed, ref } from "vue";
import SecondaryButton from "@components/button/SecondaryButton.vue";
import SettingItem from "@components/display/SettingItem.vue";
import SignInForm from "@components/form/SignInForm.vue";
import type { TunnelSignInData } from "@generated/types/journallinks";
import { translate } from "@shared/translate";

/**
 * Whose sign-in the chosen tunnel is opened with, and the form of its service while nobody signed in or to do it again.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    signIn: TunnelSignInData;
}>();

// ----------[ State ]----------

const isOpenedAgain = ref(false);

// ----------[ Computed ]----------

const isFormShown = computed(() => props.signIn.whose === null || isOpenedAgain.value);
const hint = computed(() => props.signIn.refusal ?? props.signIn.whose ?? undefined);
</script>

<template>
    <SettingItem :title="signIn.service" :hint="hint" stacks>
        <template v-if="!isFormShown">
            <SecondaryButton data-sign-in-again @click="isOpenedAgain = true">
                {{ translate("journal-links.frontend.address.sign_in_again") }}
            </SecondaryButton>
        </template>
    </SettingItem>
    <template v-if="isFormShown">
        <SignInForm
            class="py-3"
            :form="signIn.form"
            :cancelable="signIn.whose !== null"
            @cancel="isOpenedAgain = false"
            @done="isOpenedAgain = false"
        />
    </template>
</template>
