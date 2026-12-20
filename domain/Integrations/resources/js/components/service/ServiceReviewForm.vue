<script setup lang="ts">
import ServiceForm from "./ServiceForm.vue";
import StepButtons from "@components/layout/StepButtons.vue";
import { useForm } from "@inertiajs/vue3";
import { onMounted, ref } from "vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import Field from "@components/form/Field.vue";
import FieldNote from "@components/form/FieldNote.vue";
import SearchField from "@components/form/SearchField.vue";
import ReviewedActions from "./ReviewedActions.vue";
import { useSearchReload } from "@shared/useSearchReload";
import type { ReviewedActionListData, ServiceReviewFormData } from "@generated/types/integrations";

/**
 * The last step of adding a service: its name, where its requests go, and which of its actions it offers.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    reviewForm: ServiceReviewFormData;
    listing?: ReviewedActionListData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const words = ref("");

const form = useForm({
    name: props.reviewForm.name,
    chosen: { ...props.reviewForm.chosen },
});

// ----------[ Composables ]----------

const { search, isSearching } = useSearchReload("listing");

// ----------[ Lifecycle ]----------

onMounted(() => search(""));

// ----------[ Methods ]----------

function save(): void {
    form.post(props.reviewForm.saveHref, { preserveScroll: true, preserveState: "errors" });
}
</script>

<template>
    <ServiceForm class="p-4" data-service-review-form @submit="save">
        <Field v-model="form.name" :label="reviewForm.nameLabel" :error="form.errors.name" />
        <Field :model-value="reviewForm.address" :label="reviewForm.addressLabel" readonly />
        <SearchField
            v-model="words"
            inset
            :label="reviewForm.searchLabel"
            :placeholder="reviewForm.searchLabel"
            :search-delay="300"
            @search="search"
        />
        <ReviewedActions
            v-model="form.chosen"
            :listing="listing"
            :is-searching="isSearching"
            :all-label="reviewForm.allLabel"
            :none-label="reviewForm.noneLabel"
        />
        <template v-if="form.errors.chosen">
            <FieldNote tone="error" role="alert">{{ form.errors.chosen }}</FieldNote>
        </template>
        <p class="m-0 text-small text-text-2">{{ reviewForm.note }}</p>
        <StepButtons class="ml-auto">
            <PrimaryButton :pending="form.processing" data-service-save @click="save">
                {{ reviewForm.submit }}
            </PrimaryButton>
        </StepButtons>
    </ServiceForm>
</template>
