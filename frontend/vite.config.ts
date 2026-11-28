import { defineConfig } from 'vite';
import react from '@vitejs/plugin-react';

export default defineConfig({
  plugins: [react()],
  base: './',
  build: {
    // build trafia do katalogu public/, obok api.php
    outDir: '../public',
    emptyOutDir: false,
  },
  server: {
    proxy: {
      '/api.php': 'http://localhost:8000',
    },
  },
});
