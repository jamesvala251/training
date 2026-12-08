import { NavLink, useNavigate } from 'react-router-dom';
import { useAuth } from '../AuthContext';

export default function DashLayout({ title, items, children }) {
  const { user, logout } = useAuth();
  const navigate = useNavigate();

  return (
    <div className="dash">
      <aside className="sidebar">
        <NavLink to="/" className="d-flex align-items-center gap-2 px-2 mb-3 text-decoration-none">
          <span className="brand-mark">TI</span>
          <strong>Internship Hub</strong>
        </NavLink>
        <div className="small text-secondary px-2 mb-3">{user?.name}<br />{user?.role}</div>
        <nav className="d-grid gap-1">
          {items.map((item) => (
            <NavLink key={item.to} to={item.to} end={item.end} className={({ isActive }) => `side-link${isActive ? ' active' : ''}`}>
              <i className={`bi ${item.icon}`} />
              <span>{item.label}</span>
            </NavLink>
          ))}
        </nav>
        <button
          className="btn btn-line w-100 mt-4"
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
