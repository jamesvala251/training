import { Navigate, useLocation } from 'react-router-dom';
import { useAuth } from '../AuthContext';

export default function Protected({ role, children }) {
  const { user, ready } = useAuth();
  const location = useLocation();
  if (!ready) return <div className="p-5 text-center text-secondary">Loading your account…</div>;
  if (!user) return <Navigate to="/login" replace state={{ from: location.pathname }} />;
  if (user.must_change_password) return <Navigate to="/change-password" replace />;
  if (role && user.role !== role) {
    const home = user.role === 'admin' ? '/admin' : user.role === 'mentor' ? '/mentor' : '/student';
    return <Navigate to={home} replace />;
  }
  return children;
}
