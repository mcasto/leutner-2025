<template>
  <div class="import-page">
    <div class="row items-center q-mb-md">
      <q-btn flat round dense icon="mdi-arrow-left" to="/admin/articles" class="q-mr-sm">
        <q-tooltip>Back to articles</q-tooltip>
      </q-btn>
      <div class="text-h5">Import Article</div>
    </div>

    <q-btn-toggle
      v-model="form.type"
      :options="[
        { label: 'Medium', value: 'medium' },
        { label: 'Cuenca High Life', value: 'chl' },
      ]"
      class="q-mb-lg"
      @update:model-value="resetForm"
    />

    <q-file
      v-model="htmlFile"
      label="HTML File"
      accept=".html,.htm"
      outlined
      class="q-mb-md"
      @update:model-value="onFileSelected"
    >
      <template #prepend><q-icon name="mdi-file-code" /></template>
    </q-file>

    <q-file
      v-if="form.type === 'chl'"
      v-model="imageFiles"
      label="Images — select all files inside the _files folder (optional)"
      accept="image/*"
      multiple
      outlined
      class="q-mb-md"
    >
      <template #prepend><q-icon name="mdi-image-multiple" /></template>
    </q-file>

    <q-input v-model="form.id" label="Article ID (slug)" outlined class="q-mb-md" hint="e.g. my-article-title" />
    <q-input v-model="form.label" label="Title" outlined class="q-mb-md" />
    <q-input v-model="form.byline" label="Byline" outlined class="q-mb-md" />
    <q-input v-model="form.url" label="Original URL" outlined class="q-mb-md" />
    <q-input v-model="form.date" label="Date (YYYY-MM-DD)" outlined class="q-mb-md" />
    <category-select v-model="form.category_ids" :categories="categories" class="q-mb-lg" />

    <q-btn
      label="Import Article"
      color="primary"
      :loading="loading"
      :disable="!canSubmit"
      @click="submit"
    />

    <q-banner v-if="error" class="bg-negative text-white q-mt-lg rounded-borders">
      {{ error }}
    </q-banner>
  </div>
</template>

<script setup>
import { ref, computed } from "vue";
import { useRouter } from "vue-router";
import CategorySelect from "components/admin/CategorySelect.vue";
import { useAdminAuth } from "src/composables/admin-auth";

const router = useRouter();
const { adminApi, errorMessage } = useAdminAuth();

const loading = ref(false);
const categories = ref([]);
const htmlFile = ref(null);
const imageFiles = ref([]);
const error = ref("");

const form = ref({
  type: "medium",
  id: "",
  label: "",
  byline: "Carol E. Leutner",
  url: "",
  date: "",
  category_ids: [],
});

const canSubmit = computed(
  () =>
    htmlFile.value &&
    form.value.id &&
    form.value.label &&
    form.value.url &&
    form.value.date &&
    form.value.category_ids.length
);

async function loadCategories() {
  try {
    categories.value = (await adminApi("/article-categories").get().json()).categories;
  } catch (err) {
    error.value = await errorMessage(err, "Could not load categories.");
  }
}

function resetForm() {
  htmlFile.value = null;
  imageFiles.value = [];
  form.value.id = "";
  form.value.label = "";
  form.value.url = "";
  form.value.date = "";
  form.value.category_ids = [];
  error.value = "";
}

function onFileSelected(file) {
  if (!file || form.value.type !== "medium") return;

  const reader = new FileReader();
  reader.onload = (e) => {
    const doc = new DOMParser().parseFromString(e.target.result, "text/html");
    const og = (prop) =>
      doc.querySelector(`meta[property="${prop}"]`)?.getAttribute("content") ?? "";

    form.value.label = og("og:title");
    form.value.url = og("og:url");
    const published = og("article:published_time");
    form.value.date = published
      ? published.split("T")[0]
      : new Date().toISOString().split("T")[0];
    form.value.id = slugify(form.value.label);
  };
  reader.readAsText(file);
}

async function submit() {
  error.value = "";
  loading.value = true;

  const fd = new FormData();
  fd.append("type", form.value.type);
  fd.append("file", htmlFile.value);
  fd.append("id", form.value.id);
  fd.append("label", form.value.label);
  fd.append("byline", form.value.byline);
  fd.append("url", form.value.url);
  fd.append("date", form.value.date);
  form.value.category_ids.forEach((id) => fd.append("category_ids[]", id));

  if (form.value.type === "chl" && imageFiles.value?.length) {
    (Array.isArray(imageFiles.value) ? imageFiles.value : [imageFiles.value]).forEach((img) =>
      fd.append("images[]", img)
    );
  }

  try {
    const data = await adminApi("/articles/import").body(fd).post().json();
    // Review and tidy the converted text on the edit page
    router.push({ path: `/admin/articles/edit/${data.id}`, query: { imported: 1 } });
  } catch (err) {
    error.value = await errorMessage(err, "Import failed.");
  } finally {
    loading.value = false;
  }
}

function slugify(text) {
  return text
    .toLowerCase()
    .replace(/[^a-z0-9\s-]/g, "")
    .replace(/[\s-]+/g, "-")
    .replace(/^-|-$/g, "");
}

loadCategories();
</script>

<style scoped>
.import-page {
  max-width: 640px;
}
</style>
