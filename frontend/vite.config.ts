import react from '@vitejs/plugin-react'
import { defineConfig } from 'vite'

// In development the Laravel API runs on :8010 (php artisan serve);
// proxying /api keeps the browser on a single origin, so no CORS setup is needed.
export default defineConfig({
  plugins: [react()],
  server: {
    proxy: {
      '/api': process.env.VITE_API_PROXY ?? 'http://localhost:8010',
    },
  },
})
