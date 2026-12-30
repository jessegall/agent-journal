<script setup lang="ts">
import { computed } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import TitledSection from "@components/display/TitledSection.vue";
import SaveMark from "@components/feedback/SaveMark.vue";
import Icon from "@components/icon/Icon.vue";
import type { PageActionData } from "@generated/types/core";
import type { ProfileAgentData, ProfileDriverData } from "@generated/types/profiles";
import { useProfileSave } from "../../composables/profileSaves";
import ProfileError from "./ProfileError.vue";
import ProfileModelRow from "./ProfileModelRow.vue";
import { useProfileWords } from "../../composables/profileWords";

/**
 * A line for each driver with the model and effort a profile's agents run on there, and which driver is preferred when
 * there is more than one. With no driver at all it offers to add an account.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    agent: ProfileAgentData;
    accountsHref: string;
    reset?: PageActionData | null;
}>();

// ----------[ Composables ]----------

const word = useProfileWords();
const { status, error, save } = useProfileSave("choices");
const preference = useProfileSave("driver");

// ----------[ Computed ]----------

const hasChoice = computed(() => props.agent.drivers.length > 1);

// ----------[ Methods ]----------

function change(driver: ProfileDriverData, values: { model?: string; effort?: string }): void {
    save({ choices: [{ driver: driver.value, model: driver.model, effort: driver.effort, ...values }] });
}

function prefer(driver: ProfileDriverData): void {
    if (driver.value !== props.agent.driver) preference.save({ driver: driver.value });
}
</script>

<template>
    <div class="py-3.5" data-profile-models>
        <TitledSection :title="word('profile_models.title')" :level="3" compact>
            <template #aside>
                <SaveMark :status="status" />
                <template v-if="reset">
                    <PageActionButton :action="reset" is-quiet data-reset-models />
                </template>
            </template>
            <template v-if="agent.drivers.length === 0">
                <PrimaryButton :href="accountsHref" class="self-start" data-add-account>
                    <Icon name="plus" :size="13" />
                    {{ word("profile_models.add_account") }}
                </PrimaryButton>
            </template>
            <template v-else>
                <div
                    class="grid items-end text-small text-text-3 @max-xl/page:hidden"
                    :class="
                        hasChoice
                            ? 'grid-cols-[minmax(0,1fr)_8.25rem_8.25rem_4.75rem]'
                            : 'grid-cols-[minmax(0,1fr)_8.25rem_6.375rem]'
                    "
                    aria-hidden="true"
                >
                    <span />
                    <span>{{ word("profile_models.model") }}</span>
                    <span>{{ word("profile_models.effort") }}</span>
                    <template v-if="hasChoice">
                        <span class="text-right">{{ word("profile_models.preferred") }}</span>
                    </template>
                </div>
                <template v-for="driver in agent.drivers" :key="driver.value">
                    <ProfileModelRow
                        :driver="driver"
                        :has-choice="hasChoice"
                        :is-preferred="driver.value === agent.driver"
                        @change="change(driver, $event)"
                        @prefer="prefer(driver)"
                    />
                </template>
            </template>
            <template v-if="hasChoice">
                <p class="pt-1 text-small text-text-3">
                    {{ word("profile_models.takes_over") }}
                </p>
            </template>
            <ProfileError :text="error ?? preference.error.value" />
        </TitledSection>
    </div>
</template>
