// Shared sign-in state for the /admin pages. The state lives at module level,
// so every admin page sees the same session.
import { computed, ref } from "vue";
import wretch from "wretch";

const SESSION_KEY = "leutner-admin-token";

// Older versions of the import page stored the raw email/password here
sessionStorage.removeItem("leutner-admin-creds");

const saved = JSON.parse(sessionStorage.getItem(SESSION_KEY) || "null");
const token = ref(saved?.token || "");
const userName = ref(saved?.name || "");
const sessionMessage = ref(""); // shown on the login card, e.g. after a session expires

const signedIn = computed(() => !!token.value);

function clearSession() {
  token.value = "";
  userName.value = "";
  sessionStorage.removeItem(SESSION_KEY);
}

async function signIn(email, password) {
  const data = await wretch("/api/login")
    .headers({ Accept: "application/json" })
    .post({ email, password })
    .json();
  token.value = data.token;
  userName.value = data.user.name;
  sessionMessage.value = "";
  sessionStorage.setItem(SESSION_KEY, JSON.stringify({ token: token.value, name: userName.value }));
}

async function signOut() {
  try {
    await wretch("/api/logout")
      .headers({ Authorization: `Bearer ${token.value}`, Accept: "application/json" })
      .post()
      .res();
  } catch {
    // token may already be expired/revoked; sign out locally regardless
  } finally {
    clearSession();
  }
}

/**
 * A wretch request to /api/admin/<path>, signed with the admin token.
 * A 401 ends the session, so the admin area falls back to its login card;
 * the error is still thrown so the caller can stop what it was doing.
 */
function adminApi(path) {
  return wretch(`/api/admin${path}`)
    .headers({ Authorization: `Bearer ${token.value}`, Accept: "application/json" })
    .catcher(401, (err) => {
      clearSession();
      sessionMessage.value = "Your session has expired. Please sign in again.";
      throw err;
    });
}

/** The most useful message from a failed request: first validation error, then the API's error. */
async function errorMessage(err, fallback) {
  try {
    const body = err.json ?? (await err.response?.json());
    const firstValidation = body?.errors ? Object.values(body.errors)[0]?.[0] : null;
    return firstValidation || body?.error || body?.message || fallback;
  } catch {
    return fallback;
  }
}

export function useAdminAuth() {
  return { token, userName, signedIn, sessionMessage, signIn, signOut, adminApi, errorMessage };
}
