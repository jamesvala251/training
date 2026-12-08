import axios from 'axios';

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || '/api',
});

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('tih_token');
  if (token) config.headers.Authorization = `Bearer ${token}`;
  return config;
});

export function errMsg(error) {
  const data = error?.response?.data;
  if (!data) return 'Unable to reach the server. Check that the API is running.';
  if (data.errors) {
    const first = Object.values(data.errors)[0];
    if (Array.isArray(first) && first[0]) return first[0];
  }
  return data.message || 'Request failed.';
}

export function inr(amount) {
  return new Intl.NumberFormat('en-IN', {
    style: 'currency',
    currency: 'INR',
    maximumFractionDigits: 0,
  }).format(Number(amount || 0));
}

export function statusClass(status) {
  return `badge-soft badge-${String(status || '').toLowerCase()}`;
}

export async function saveFile(path, filename) {
  const response = await api.get(path, { responseType: 'blob' });
  const url = URL.createObjectURL(response.data);
  const link = document.createElement('a');
  link.href = url;
  link.download = filename;
  link.click();
  URL.revokeObjectURL(url);
}

export default api;
