<script setup lang="ts">
import { useHttp as http } from "@inertiajs/vue3";
import { panel as documentLookup } from "@generated/routes/documents";

const props = defineProps<{ recordKey: string }>();
const client = http({});
void client.get(documentLookup({ recordKey: props.recordKey }).url);
</script>
