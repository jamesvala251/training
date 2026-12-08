import { NavLink, useNavigate } from 'react-router-dom';
import { useAuth } from '../AuthContext';

export default function DashLayout({ title, items, children }) {
  const { user, logout } = useAuth();
  const navigate = useNavigate();

  return (
    <div className="dash">
      <aside className="sidebar">
        <NavLink to="/" className="brand px-2 mb-4">
          <span className="brand-mark">TI</span>
          <span>
            <strong>Internship Hub</strong>
            <small>Tech Inclusive</small>
          </span>
        </NavLink>
        <nav className="d-grid gap-1">
          {items.map((item) => (
            <NavLink key={item.to} to={item.to} end={item.end} className={({ isActive }) => `side-link${isActive ? ' active' : ''}`}>
              <i className={`bi ${item.icon}`} />
              <span>{item.label}</span>
            </NavLink>
          ))}
        </nav>
        <div className="side-user">
          <span className="side-avatar">{(user?.name || 'U').slice(0, 1)}</span>
          <div>
            <strong>{user?.name}</strong>
            <small>{user?.role}</small>
          </div>
        </div>
        <button
          className="btn btn-line w-100"
          onClick={async () => { await logout(); navigate('/'); }}
        >
          Log out
        </button>
      </aside>
      <main className="dash-main">
        <div className="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
          <h1 className="h3 mb-0 display">{title}</h1>
        </div>
        {children}
      </main>
    </div>
  );
}
