import axios from 'axios';

// Backend API root. All Laravel routes live under /api,
// so we include it here to keep call sites clean (api.get('/me')).
const baseURL =
  import.meta.env.VITE_API_URL || 'http://localhost:8000';

const api = axios.create({
  baseURL: `${baseURL}/api`,   // ⚠️ add /api — your routes are under /api/*
  withCredentials: false,      // ⚠️ token auth, NOT cookies
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
});

// Attach the Bearer token to every request
api.interceptors.request.use((config) => {
  const token = localStorage.getItem('auth_token');
  if (token && token !== 'undefined' && token !== 'null') {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

// Global 401 handler: clear stale token and bounce to login
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem('auth_token');
      // Optional: redirect to login if not already there
      // if (!window.location.pathname.includes('/login')) {
      //   window.location.href = '/login';
      // }
    }
    return Promise.reject(error);
  }
);

// Kept for backward compatibility with AuthContext.
// With token auth there is no CSRF cookie to fetch — this is a no-op.
// You can safely call it; it just resolves immediately.
export async function ensureCsrfCookie() {
  return Promise.resolve();
}

export default api;