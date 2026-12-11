<script setup lang="ts">
import { useHttp as http } from "@inertiajs/vue3";
import { index as settingsPage } from "@generated/routes/settings";

const props = defineProps<{ service: string }>();
const settingsAddress = settingsPage({ query: { service: props.service } }).url;
const logClient = http({});
void logClient.get(settingsAddress);
</script>
