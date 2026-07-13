/* eslint-disable react-refresh/only-export-components */
import { createContext, useContext, useEffect, useState } from 'react';
import authService from '../services/authService';

const AuthContext = createContext(null);

const TOKEN_KEY = 'tg_token';
const USER_KEY  = 'tg_user';

export function AuthProvider({ children }) {
  const [token, setToken] = useState(() => localStorage.getItem(TOKEN_KEY));
  const [user,  setUser]  = useState(() => {
    try { return JSON.parse(localStorage.getItem(USER_KEY)) || null; }
    catch { return null; }
  });
  const [loading, setLoading] = useState(true);

  // On first load, if we have a token, confirm it's still valid.
  useEffect(() => {
    let active = true;
    if (!token) { setLoading(false); return; }
    authService.me()
      .then((res) => { if (active) { const u = res.data?.data ?? res.data; setUser(u); localStorage.setItem(USER_KEY, JSON.stringify(u)); } })
      .catch(() => { if (active) logout(); })
      .finally(() => { if (active) setLoading(false); });
    return () => { active = false; };
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const persist = (u, t) => {
    setUser(u); setToken(t);
    localStorage.setItem(TOKEN_KEY, t);
    localStorage.setItem(USER_KEY, JSON.stringify(u));
  };

  const login = async (email, password) => {
    const res = await authService.login(email, password);
    const { user: u, token: t } = res.data.data;
    persist(u, t);
    return u;
  };

  const register = async (name, email, password) => {
    const res = await authService.register(name, email, password);
    const { user: u, token: t } = res.data.data;
    persist(u, t);
    return u;
  };

  const logout = () => {
    // Best-effort server-side token revoke (don't block the UI on it).
    authService.logout().catch(() => {});
    // Clear client state + storage immediately.
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(USER_KEY);
    setUser(null);
    setToken(null);
    // Hard redirect guarantees a clean signed-out state regardless of where
    // we were in the app.
    window.location.assign('/login');
  };

  return (
    <AuthContext.Provider value={{ user, token, loading, isAuthenticated: !!token, login, register, logout }}>
      {children}
    </AuthContext.Provider>
  );
}

export const useAuth = () => {
  const ctx = useContext(AuthContext);
  if (!ctx) throw new Error('useAuth must be used inside AuthProvider');
  return ctx;
};
