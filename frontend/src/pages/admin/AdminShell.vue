<template>
  <q-page class="q-pa-lg admin-shell">
    <!-- Login -->
    <q-card v-if="!signedIn" flat bordered class="q-pa-lg login-card">
      <div class="text-h6 q-mb-md">Admin Sign In</div>
      <q-input v-model="email" label="Email" outlined class="q-mb-md" @keyup.enter="submitSignIn" />
      <q-input
        v-model="password"
        label="Password"
        type="password"
        outlined
        class="q-mb-md"
        @keyup.enter="submitSignIn"
      />
      <div v-if="authError || sessionMessage" class="text-negative text-caption q-mb-md">
        {{ authError || sessionMessage }}
      </div>
      <q-btn label="Sign In" color="primary" :loading="loading" @click="submitSignIn" />
    </q-card>

    <template v-else>
      <div class="row items-center q-mb-lg admin-bar">
        <q-btn flat dense no-caps label="Dashboard" to="/admin" exact />
        <q-btn flat dense no-caps label="Articles" to="/admin/articles" class="q-ml-sm" />
        <q-btn flat dense no-caps label="Categories" to="/admin/categories" class="q-ml-sm" />
        <q-space />
        <span class="text-caption text-grey-7 q-mr-sm">{{ userName }}</span>
        <q-btn label="Sign Out" flat dense size="sm" :loading="loading" @click="submitSignOut" />
      </div>

      <router-view :key="$route.fullPath" />
    </template>
  </q-page>
</template>

<script setup>
import { ref } from "vue";
import { useAdminAuth } from "src/composables/admin-auth";

const { signedIn, userName, sessionMessage, signIn, signOut, errorMessage } = useAdminAuth();

const email = ref("");
const password = ref("");
const authError = ref("");
const loading = ref(false);

async function submitSignIn() {
  authError.value = "";
  loading.value = true;
  try {
    await signIn(email.value, password.value);
    password.value = "";
  } catch (err) {
    authError.value = await errorMessage(err, "Sign in failed.");
  } finally {
    loading.value = false;
  }
}

async function submitSignOut() {
  loading.value = true;
  await signOut();
  loading.value = false;
}
</script>

<style scoped>
.admin-shell {
  max-width: 1100px;
  margin: 0 auto;
}
.login-card {
  max-width: 480px;
  margin: 0 auto;
}
.admin-bar {
  border-bottom: 1px solid rgba(0, 0, 0, 0.12);
  padding-bottom: 8px;
}
</style>
