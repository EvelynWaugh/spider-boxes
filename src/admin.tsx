import React from "react";
import ReactDOM from "react-dom/client";
import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { AdminApp } from "@/components/AdminApp";
import { ReviewsApp } from "@/components/ReviewsApp";
import { ToastProvider } from "@/components/Toast";
import "@/styles/admin.css";

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      retry: 1,
      staleTime: 5 * 60 * 1000,
    },
  },
});

const mainAppRoot = document.getElementById("spider-boxes-main-app");
if (mainAppRoot) {
  ReactDOM.createRoot(mainAppRoot).render(
    <React.StrictMode>
      <QueryClientProvider client={queryClient}>
        <ToastProvider>
          <AdminApp />
        </ToastProvider>
      </QueryClientProvider>
    </React.StrictMode>
  );
}

const reviewsAppRoot = document.getElementById("spider-boxes-reviews-app");
if (reviewsAppRoot) {
  ReactDOM.createRoot(reviewsAppRoot).render(
    <React.StrictMode>
      <QueryClientProvider client={queryClient}>
        <ToastProvider>
          <ReviewsApp />
        </ToastProvider>
      </QueryClientProvider>
    </React.StrictMode>
  );
}
