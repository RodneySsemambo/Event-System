import axios from 'axios';

const baseURL = import.meta.env.VITE_API_URL || 'http://localhost:8000';

const api = axios.create({
  baseURL,
  withCredentials: false,
  headers: {
    Accept: 'application/json',
    // Do NOT set Content-Type here. Axios sets it per request:
    // - application/json for plain objects
    // - lets the browser set multipart/form-data + boundary for FormData
  },
});

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('auth_token');

  // Belt-and-suspenders: if anything (per-call overrides, defaults) added a
  // JSON content-type to a FormData payload, strip it. Use AxiosHeaders'
  // `.delete()` since `delete config.headers['Content-Type']` doesn't work
  // on AxiosHeaders (keys are normalised).
  if (config.data instanceof FormData) {
    if (config.headers && typeof config.headers.delete === 'function') {
      config.headers.delete('Content-Type');
      config.headers.delete('content-type');
    } else {
      delete config.headers['Content-Type'];
      delete config.headers['content-type'];
    }
  }

  if (token && token !== 'undefined' && token !== 'null') {
    config.headers.Authorization = `Bearer ${token}`;
  }

  return config;
});

export async function ensureCsrfCookie() {
  return Promise.resolve();
}

export default api;