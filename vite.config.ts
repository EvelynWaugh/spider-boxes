import { defineConfig } from "vite";
import react from "@vitejs/plugin-react";
import { resolve } from "path";
import { fileURLToPath, URL } from "node:url";
import { writeFileSync } from "node:fs";

const __dirname = fileURLToPath(new URL(".", import.meta.url));

function wordpressAssets() {
  return {
    name: "spider-boxes-wp-assets",
    closeBundle() {
      const version = Date.now().toString();
      for (const entry of ["admin", "frontend"]) {
        writeFileSync(
          resolve(__dirname, `assets/dist/${entry}.asset.php`),
          `<?php\nreturn array('dependencies' => array(), 'version' => '${version}');\n`
        );
      }
    },
  };
}

export default defineConfig({
  plugins: [react(), wordpressAssets()],
  build: {
    outDir: "assets/dist",
    emptyOutDir: true,
    sourcemap: true,
    rollupOptions: {
      input: {
        admin: resolve(__dirname, "./src/admin.tsx"),
        frontend: resolve(__dirname, "./src/frontend.tsx"),
      },
      output: {
        entryFileNames: "[name].js",
        chunkFileNames: "[name]-[hash].js",
        assetFileNames: "[name].[ext]",
      },
    },
    manifest: true,
  },
  resolve: {
    alias: {
      "@": resolve(__dirname, "./src"),
    },
  },
});
