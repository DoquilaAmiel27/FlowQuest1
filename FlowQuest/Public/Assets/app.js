// Shared utilities for FlowQuest pages
// Provides auth helpers, role-based redirects, and a fetch wrapper.
const App = (() => {
  const apiBase = '../api';
  const tokenKey = 'flowquest_token';
  const userKey = 'flowquest_user';

  const getToken = () => localStorage.getItem(tokenKey);

  const getUser = () => {
    try {
      return JSON.parse(localStorage.getItem(userKey) || '{}');
    } catch (e) {
      return {};
    }
  };

  const normalizeRole = (role) => String(role || '').trim().toLowerCase();

  const redirectByRole = (role) => {
    const r = normalizeRole(role);
    // Explicitly check for admin/staff roles
    if (r === 'admin' || r === 'administrator' || r === 'staff' || r.includes('admin') || r.includes('staff')) {
      window.location.href = 'admin_dashboard.html';
    } else if (r === 'user' || r === 'student') {
      window.location.href = 'user_dashboard.html';
    } else {
      // Default to user dashboard for unknown roles
      window.location.href = 'user_dashboard.html';
    }
  };

  const requireAuth = () => {   
    const token = getToken();
    if (!token) {
      window.location.href = 'index.html';
      return null;
    }
    return token;
  };

  const logout = (e) => {
    if (e) {
      e.preventDefault();
      e.stopPropagation();
    }
    try {
      // Clear all auth data
      localStorage.removeItem(tokenKey);
      localStorage.removeItem(userKey);
      // Force redirect to login page - use replace to prevent back button
      window.location.replace('index.html');
    } catch (err) {
      console.error('Logout error:', err);
      // Fallback: try href if replace fails
      window.location.href = 'index.html';
    }
  };

  const fetchJSON = async (url, options = {}) => {
    const token = getToken();
    const headers = {
      'Content-Type': 'application/json',
      ...(options.headers || {})
    };
    if (token) headers['Authorization'] = 'Bearer ' + token;

    const res = await fetch(url, { ...options, headers });
    let data = {};
    try { data = await res.json(); } catch (e) { /* ignore */ }

    if (res.status === 401) {
      logout();
      throw new Error('Unauthorized');
    }
    if (!res.ok) {
      const err = new Error(data.error || 'Request failed');
      err.response = data;
      err.status = res.status;
      throw err;
    }
    return data;
  };

  return {
    apiBase,
    getToken,
    getUser,
    normalizeRole,
    redirectByRole,
    requireAuth,
    logout,
    fetchJSON
  };
})();

