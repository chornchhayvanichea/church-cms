import { END_POINTS } from "~/constants/api";
import { api } from "./axios";
import type { ApiResponse } from "~/types/dataWrapper";
import type { User } from "~/types/userTypes";
import type { LoginData } from "~/types/authTypes";

export const getUserApi = () => {
  return api.get<ApiResponse<User>>(END_POINTS.USER.GET);
};

// Hits the Nuxt server route, not Laravel: that route swaps the credentials for
// a token and keeps it in an HttpOnly cookie.
export const loginApi = (data: LoginData) => {
  return api.post<{ message: string; success: boolean }>(END_POINTS.AUTH.LOGIN, data);
};

export const logoutApi = () => {
  return api.post<{ message: string }>(END_POINTS.AUTH.LOGOUT);
};
