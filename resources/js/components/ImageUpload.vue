<script setup lang="ts">
import { computed, onBeforeUnmount, ref } from "vue";
import { ImagePlus, RefreshCw, X } from "@lucide/vue";

interface Props {
    label?: string;
    preview?: string | null;
    error?: string | string[];
    hint?: string;
}

const props = withDefaults(defineProps<Props>(), {
    label: "Imagen del producto",
    preview: null,
    hint: "Cuadrada 1:1 · 600 × 600 px · WEBP (también JPG/PNG) · fondo blanco · máx. 4 MB",
});

const emit = defineEmits<{
    select: [file: File | null];
}>();

const input = ref<HTMLInputElement | null>(null);
const dragging = ref(false);
const previewUrl = ref<string | null>(props.preview);
const fileName = ref<string | null>(null);
const localError = ref("");

const errorText = computed(() => {
    if (localError.value) return localError.value;
    if (!props.error) return "";
    return Array.isArray(props.error) ? props.error[0] : props.error;
});

const hasImage = computed(() => !!previewUrl.value);

const openPicker = () => input.value?.click();

const applyFile = (file: File) => {
    localError.value = "";

    if (!["image/jpeg", "image/png", "image/webp"].includes(file.type)) {
        localError.value = "La imagen debe ser JPG, PNG o WEBP.";
        return;
    }

    if (file.size > 4 * 1024 * 1024) {
        localError.value = "La imagen no puede superar los 4 MB.";
        return;
    }

    if (previewUrl.value?.startsWith("blob:")) {
        URL.revokeObjectURL(previewUrl.value);
    }

    fileName.value = file.name;
    previewUrl.value = URL.createObjectURL(file);
    emit("select", file);
};

const onFileChange = (event: Event) => {
    const files = (event.target as HTMLInputElement).files;
    if (files?.[0]) applyFile(files[0]);
};

const onDrop = (event: DragEvent) => {
    dragging.value = false;
    const files = event.dataTransfer?.files;
    if (files?.[0]) applyFile(files[0]);
};

const clearLabel = computed(() =>
    props.preview ? "Descartar cambio" : "Quitar imagen",
);

const clearSelection = () => {
    localError.value = "";
    fileName.value = null;

    if (previewUrl.value?.startsWith("blob:")) {
        URL.revokeObjectURL(previewUrl.value);
    }

    // Si ya había una imagen guardada, se restaura en lugar de eliminarla.
    previewUrl.value = props.preview;

    if (input.value) input.value.value = "";

    emit("select", null);
};

onBeforeUnmount(() => {
    if (previewUrl.value?.startsWith("blob:")) {
        URL.revokeObjectURL(previewUrl.value);
    }
});
</script>

<template>
    <div class="space-y-2">
        <div class="flex items-center justify-between gap-2">
            <span class="block text-sm font-medium text-foreground">
                {{ label }}
            </span>
            <span
                v-if="fileName"
                class="truncate font-mono text-xs text-muted-foreground"
            >
                {{ fileName }}
            </span>
        </div>

        <input
            ref="input"
            type="file"
            accept="image/jpeg,image/png,image/webp"
            class="sr-only"
            @change="onFileChange"
        />

        <!-- Con imagen: vista previa -->
        <div v-if="hasImage" class="space-y-3">
            <div
                class="relative flex h-56 w-full items-center justify-center overflow-hidden rounded-xl border border-border bg-muted/40"
            >
                <img
                    :src="previewUrl as string"
                    alt="Vista previa del producto"
                    class="h-full w-full object-contain"
                />
            </div>
            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-md border border-input bg-background px-3 py-1.5 text-sm font-medium text-foreground transition-colors hover:bg-accent hover:text-accent-foreground"
                    @click="openPicker"
                >
                    <RefreshCw class="h-4 w-4" />
                    Cambiar imagen
                </button>
                <button
                    v-if="fileName"
                    type="button"
                    class="inline-flex items-center gap-2 rounded-md px-3 py-1.5 text-sm font-medium text-muted-foreground transition-colors hover:bg-muted hover:text-foreground"
                    @click="clearSelection"
                >
                    <X class="h-4 w-4" />
                    {{ clearLabel }}
                </button>
            </div>
        </div>

        <!-- Sin imagen: zona para arrastrar o seleccionar -->
        <button
            v-else
            type="button"
            class="flex h-56 w-full flex-col items-center justify-center gap-3 rounded-xl border-2 border-dashed px-6 text-center transition-colors"
            :class="
                dragging
                    ? 'border-primary bg-primary/5'
                    : 'border-input bg-muted/30 hover:border-ring hover:bg-muted/50'
            "
            @click="openPicker"
            @dragover.prevent="dragging = true"
            @dragleave.prevent="dragging = false"
            @drop.prevent="onDrop"
        >
            <span
                class="flex h-12 w-12 items-center justify-center rounded-full bg-muted text-muted-foreground"
            >
                <ImagePlus class="h-6 w-6" />
            </span>
            <span class="text-sm font-medium text-foreground">
                Arrastra una imagen aquí o haz clic para seleccionarla
            </span>
            <span class="text-xs text-muted-foreground">
                Se generará automáticamente una miniatura
            </span>
        </button>

        <p v-if="errorText" class="text-sm font-medium text-red-600 dark:text-red-400">
            {{ errorText }}
        </p>
        <p v-else class="text-xs text-muted-foreground">{{ hint }}</p>
    </div>
</template>
