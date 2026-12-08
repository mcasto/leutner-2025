<template>
  <div>
    <div class="text-h5 q-mb-lg">Dashboard</div>

    <div class="row q-col-gutter-md">
      <div class="col-12 col-sm-6 col-md-4">
        <q-card flat bordered>
          <q-card-section>
            <div class="text-overline text-grey-7">Articles</div>
            <div class="text-h4">
              <q-spinner v-if="articleCount === null" size="sm" />
              <template v-else>{{ articleCount }}</template>
            </div>
          </q-card-section>
          <q-card-actions>
            <q-btn flat color="primary" label="Manage" to="/admin/articles" />
            <q-btn flat color="primary" label="Import" to="/admin/articles/import" />
          </q-card-actions>
        </q-card>
      </div>
      <div class="col-12 col-sm-6 col-md-4">
        <q-card flat bordered>
          <q-card-section>
            <div class="text-overline text-grey-7">Article Categories</div>
            <div class="text-body2">Set the order they appear in the Media menu.</div>
          </q-card-section>
          <q-card-actions>
            <q-btn flat color="primary" label="Arrange" to="/admin/categories" />
          </q-card-actions>
        </q-card>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from "vue";
import { useAdminAuth } from "src/composables/admin-auth";

const { adminApi } = useAdminAuth();

const articleCount = ref(null);

adminApi("/articles")
  .get()
  .json()
  .then((data) => (articleCount.value = data.articles.length))
  .catch(() => (articleCount.value = "—"));
</script>
