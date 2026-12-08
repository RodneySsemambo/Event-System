import axios from 'axios';

// Normalize: strip trailing slashes and a trailing /api if present,
// then append exactly one /api. Works whether VITE_API_URL is
// "https://host" or "https://host/api".
const rawBase = import.meta.env.VITE_API_URL || 'http://localhost:8000';
const host = rawBase.replace(/\/+$/, '').replace(/\/api$/, '');
const baseURL = `${host}/api`;
console.log('VITE_API_URL =', import.meta.env.VITE_API_URL);
const api = axios.create({
  baseURL,
  withCredentials: false,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
});

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('auth_token');
  if (token && token !== 'undefined' && token !== 'null') {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      localStorage.removeItem('auth_token');
    }
    return Promise.reject(error);
  }
);

// No-op kept for backward compatibility with AuthContext
export async function ensureCsrfCookie() {
  return Promise.resolve();
}

export default api;