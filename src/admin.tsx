import React from "react";
import ReactDOM from "react-dom/client";
import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { AdminApp } from "@/components/AdminApp";
import { ReviewsApp } from "@/components/ReviewsApp";
import { MetaboxApp } from "@/components/MetaboxApp";
import "@/styles/admin.css";

const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      retry: 1,
      staleTime: 5 * 60 * 1000, // 5 minutes
    },
  },
});

// Admin App for main Spider Boxes page (Fields, Sections, Components and their types)
const mainAppRoot = document.getElementById("spider-boxes-main-app");
if (mainAppRoot) {
  ReactDOM.createRoot(mainAppRoot).render(
    <React.StrictMode>
      <QueryClientProvider client={queryClient}>
        <AdminApp />
      </QueryClientProvider>
    </React.StrictMode>,
  );
}

// Universal Metabox App for any registered section
const exampleAppRoot = document.getElementById("spider-boxes-example-app");
if (exampleAppRoot) {
  const sectionId = exampleAppRoot.dataset.sectionId || "example_section";
  const context = (exampleAppRoot.dataset.context || "post") as "post" | "comment" | "term";
  const objectId = parseInt(exampleAppRoot.dataset.objectId || "0", 10);

  ReactDOM.createRoot(exampleAppRoot).render(
    <React.StrictMode>
      <QueryClientProvider client={queryClient}>
        <MetaboxApp sectionId={sectionId} context={context} objectId={objectId} />
      </QueryClientProvider>
    </React.StrictMode>,
  );
}

// Reviews App for Spider Product Reviews page
const reviewsAppRoot = document.getElementById("spider-boxes-reviews-app");
if (reviewsAppRoot) {
  ReactDOM.createRoot(reviewsAppRoot).render(
    <React.StrictMode>
      <QueryClientProvider client={queryClient}>
        <ReviewsApp />
      </QueryClientProvider>
    </React.StrictMode>,
  );
}
