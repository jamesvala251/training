import { createContext, useContext, useEffect, useMemo, useState } from 'react';
import api from './api';

const AuthContext = createContext(null);

export function AuthProvider({ children }) {
  const [user, setUser] = useState(() => {
    const raw = localStorage.getItem('tih_user');
    return raw ? JSON.parse(raw) : null;
  });
  const [ready, setReady] = useState(false);

  useEffect(() => {
    const token = localStorage.getItem('tih_token');
    if (!token) {
      setReady(true);
      return;
    }
    api.get('/me')
      .then((res) => {
        setUser(res.data.user);
        localStorage.setItem('tih_user', JSON.stringify(res.data.user));
      })
      .catch(() => {
        localStorage.removeItem('tih_token');
        localStorage.removeItem('tih_user');
        setUser(null);
      })
      .finally(() => setReady(true));
  }, []);

  const persist = (payload) => {
    localStorage.setItem('tih_token', payload.token);
    localStorage.setItem('tih_user', JSON.stringify(payload.user));
    setUser(payload.user);
  };

  const value = useMemo(() => ({
    user,
    ready,
    async login(form) {
      const { data } = await api.post('/login', form);
      persist(data);
      return data.user;
    },
    async register(form) {
      const { data } = await api.post('/register', form);
      persist(data);
      return data.user;
    },
    async logout() {
      try { await api.post('/logout'); } catch { /* token may already be gone */ }
      localStorage.removeItem('tih_token');
      localStorage.removeItem('tih_user');
      setUser(null);
    },
    refresh(next) {
      setUser(next);
      localStorage.setItem('tih_user', JSON.stringify(next));
    },
  }), [user, ready]);

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
}

export function useAuth() {
  return useContext(AuthContext);
}
