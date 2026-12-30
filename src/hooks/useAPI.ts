import { useCallback } from "react";

interface APIResponse<T = unknown> {
  data: T;
  success: boolean;
  message?: string;
}

export const useAPI = () => {
  const baseURL = (window as any).spiderBoxesAdmin?.restUrl || "/wp-json/spider-boxes/v1";
  const nonce = (window as any).spiderBoxesAdmin?.nonce || "";

  const request = useCallback(
    async <T = unknown>(endpoint: string, options: RequestInit = {}): Promise<T> => {
      const url = `${baseURL}${endpoint.startsWith("/") ? endpoint : `/${endpoint}`}`;
      const headers: HeadersInit = {
        "Content-Type": "application/json",
        "X-WP-Nonce": nonce,
        ...options.headers,
      };

      const response = await fetch(url, { ...options, headers });
      const payload = await response.json().catch(() => ({}));

      if (!response.ok) {
        throw new Error(payload.message || `HTTP ${response.status}: ${response.statusText}`);
      }

      if (payload && typeof payload === "object" && "success" in payload) {
        const apiResponse = payload as APIResponse<T>;
        if (!apiResponse.success) {
          throw new Error(apiResponse.message || "API request failed");
        }
        return apiResponse.data;
      }

      return payload as T;
    },
    [baseURL, nonce]
  );

  const get = useCallback(<T = unknown>(endpoint: string) => request<T>(endpoint, { method: "GET" }), [request]);
  const post = useCallback(<T = unknown>(endpoint: string, data?: unknown) => request<T>(endpoint, { method: "POST", body: data ? JSON.stringify(data) : undefined }), [request]);
  const put = useCallback(<T = unknown>(endpoint: string, data?: unknown) => request<T>(endpoint, { method: "PUT", body: data ? JSON.stringify(data) : undefined }), [request]);
  const patch = useCallback(<T = unknown>(endpoint: string, data?: unknown) => request<T>(endpoint, { method: "PATCH", body: data ? JSON.stringify(data) : undefined }), [request]);
  const del = useCallback(<T = unknown>(endpoint: string) => request<T>(endpoint, { method: "DELETE" }), [request]);
  const getReviewFields = useCallback(async () => request<{ fields: Record<string, unknown> }>("/reviews/fields"), [request]);

  return { request, get, post, put, patch, del, getReviewFields };
};
