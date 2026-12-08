<template>
  <div class="edit-page">
    <div class="row items-center q-mb-md">
      <q-btn flat round dense icon="mdi-arrow-left" to="/admin/articles" class="q-mr-sm">
        <q-tooltip>Back to articles</q-tooltip>
      </q-btn>
      <div class="text-h5">Edit Article</div>
    </div>

    <div v-if="loading" class="q-pa-xl flex flex-center"><q-spinner size="lg" /></div>

    <q-banner v-else-if="loadError" class="bg-negative text-white rounded-borders">
      {{ loadError }}
    </q-banner>

    <template v-else>
      <q-banner v-if="route.query.imported" class="bg-positive text-white rounded-borders q-mb-md">
        Imported. Check the converted text below, fix anything that came through wrong, and save.
      </q-banner>

      <q-input
        :model-value="slug"
        label="Article ID (slug)"
        outlined
        readonly
        class="q-mb-md"
        hint="Part of the article's web address, so it can't be changed here"
      />
      <q-input v-model="form.label" label="Title" outlined class="q-mb-md" />
      <q-input v-model="form.byline" label="Byline" outlined class="q-mb-md" />
      <q-input v-model="form.url" label="Original URL" outlined class="q-mb-md" clearable />
      <q-input v-model="form.date" label="Date (YYYY-MM-DD)" outlined class="q-mb-md" />
      <category-select v-model="form.category_ids" :categories="categories" class="q-mb-lg" />

      <div class="text-subtitle1 q-mb-xs">Article text</div>
      <div v-if="!hadBody" class="text-caption text-grey-7 q-mb-sm">
        This article has no text of its own (its content is the linked file). Leave this empty to
        keep it that way.
      </div>
      <q-editor
        v-model="form.html"
        :toolbar="editorToolbar"
        :definitions="editorDefinitions"
        min-height="24rem"
        class="q-mb-md"
      />

      <q-btn label="Save" color="primary" :loading="saving" :disable="!canSave" @click="save" />
      <q-btn label="Back to articles" flat class="q-ml-sm" :disable="saving" to="/admin/articles" />
    </template>
  </div>
</template>

<script setup>
import { computed, ref } from "vue";
import { useRoute } from "vue-router";
import { useQuasar } from "quasar";
import MarkdownIt from "markdown-it";
import CategorySelect from "components/admin/CategorySelect.vue";
import { useAdminAuth } from "src/composables/admin-auth";

const route = useRoute();
const $q = useQuasar();
const { adminApi, errorMessage } = useAdminAuth();
const md = new MarkdownIt({ html: true });

const editorToolbar = [
  ["bold", "italic", "underline", "strike"],
  ["h2", "h3", "p", "quote"],
  ["unordered", "ordered", "link", "hr"],
  ["removeFormat", "undo", "redo"],
  ["viewsource"],
];

// Re-skin Quasar's built-in source toggle as a "code" button
const editorDefinitions = {
  viewsource: { icon: "mdi-code-tags", tip: "Edit HTML" },
};

const slug = route.params.id;
const loading = ref(true);
const loadError = ref("");
const saving = ref(false);
const categories = ref([]);
const hadBody = ref(true);

const form = ref({
  label: "",
  byline: "",
  url: "",
  date: "",
  category_ids: [],
  html: "",
});

const canSave = computed(
  () => form.value.label && form.value.byline && form.value.date && form.value.category_ids.length
);

async function load() {
  try {
    const [articleData, categoryData] = await Promise.all([
      adminApi(`/articles/${encodeURIComponent(slug)}`).get().json(),
      adminApi("/article-categories").get().json(),
    ]);
    const article = articleData.article;
    categories.value = categoryData.categories;
    hadBody.value = article.markdown !== null;
    form.value = {
      label: article.label,
      byline: article.byline,
      url: article.url ?? "",
      date: article.date,
      category_ids: article.category_ids,
      html: article.markdown ? md.render(article.markdown) : "",
    };
  } catch (err) {
    loadError.value =
      err?.status === 404
        ? `No article with ID '${slug}' exists.`
        : await errorMessage(err, "Could not load the article.");
  } finally {
    loading.value = false;
  }
}

async function save() {
  saving.value = true;
  try {
    const data = await adminApi(`/articles/${encodeURIComponent(slug)}`)
      .put({ ...form.value, url: form.value.url || null })
      .json();
    // A toast, not an inline banner: the Save button sits below a tall editor,
    // so a banner there is easy to miss
    $q.notify({ type: "positive", message: data.message, position: "top", icon: "mdi-check-circle" });
  } catch (err) {
    $q.notify({
      type: "negative",
      message: await errorMessage(err, "Save failed."),
      position: "top",
      timeout: 8000,
      actions: [{ icon: "mdi-close", color: "white", round: true }],
    });
  } finally {
    saving.value = false;
  }
}

load();
</script>

<style scoped>
.edit-page {
  max-width: 820px;
}
</style>
