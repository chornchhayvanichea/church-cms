import { getUserApi, loginApi, logoutApi } from "~/services/auth";
import type { LoginData } from "~/types/authTypes";
import type { User } from "~/types/userTypes";

export const useAuthStore = defineStore("auth", () => {
  const user = ref<User | null>(null);
  const error = ref<string | null | undefined>(null);
  const loading = ref(false);
  const message = ref<string | null>(null);

  const isLoggedIn = computed(() => user.value != null);

  const isAdmin = computed(
    () => user.value?.role === "admin" || user.value?.role === "dev",
  );
  const isDev = computed(() => user.value?.role === "dev");

  const getUser = async () => {
    loading.value = true;
    try {
      const response = await getUserApi();
      user.value = response.data.data;
    } catch (e) {
      // No valid token: stay logged out rather than keeping stale state.
      user.value = null;
      console.error(e);
    } finally {
      loading.value = false;
    }
  };
  const login = async (data: LoginData) => {
    loading.value = true;
    error.value = null;
    try {
      await loginApi(data);
      await getUser();
    } catch (e) {
      error.value =
        (e as { response?: { data?: { message?: string } } })?.response?.data
          ?.message ?? "Invalid credentials. Please try again.";
    } finally {
      loading.value = false;
    }
  };
  const logout = async () => {
    await logoutApi();
    user.value = null;
    // media is per-user data: don't let the next login see the previous cache
    useMediaStore().reset();
    await navigateTo("/auth/login");
  };
  const values = {
    user,
    error,
    loading,
    message,
    isLoggedIn,
    isAdmin,
    isDev,
    getUser,
    login,
    logout,
  };
  return values;
});
