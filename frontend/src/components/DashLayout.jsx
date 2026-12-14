import { useEffect, useState } from 'react';
import { Link, NavLink, useNavigate } from 'react-router-dom';
import api from '../api';
import { useAuth } from '../AuthContext';
import BrandMark from './BrandMark';

export default function DashLayout({ title, items, children, variant }) {
  const { user, logout } = useAuth();
  const navigate = useNavigate();
  const [open, setOpen] = useState(false);
  const [accountOpen, setAccountOpen] = useState(false);
  const [notesOpen, setNotesOpen] = useState(false);
  const [notes, setNotes] = useState([]);

  useEffect(() => {
    if (user?.role !== 'student') return undefined;
    let active = true;
    api.get('/student/notifications').then((res) => {
      if (active) setNotes(res.data.data || []);
    }).catch(() => {});
    return () => { active = false; };
  }, [user]);

  const profile = user?.role === 'student' ? '/student/profile' : user?.role === 'admin' ? '/admin/settings' : '/mentor';

  return (
    <div className={`dash${variant === 'admin' ? ' dash-admin' : ''}${open ? ' nav-open' : ''}`}>
      <button type="button" className="dash-scrim" aria-label="Close menu" onClick={() => setOpen(false)} />
      <aside className="sidebar">
        <NavLink to="/" className="brand px-2 mb-4" onClick={() => setOpen(false)}>
          <BrandMark />
          <span>
            <strong>Internship Hub</strong>
            <small>Tech Inclusive</small>
          </span>
        </NavLink>
        <nav className="d-grid gap-1">
          {items.map((item) => (
            item.section ? (
              <div key={item.section} className="nav-section">{item.section}</div>
            ) : (
              <NavLink key={item.to + item.label} to={item.to} end={item.end} className={({ isActive }) => `side-link${isActive ? ' active' : ''}`} onClick={() => setOpen(false)}>
                <i className={`bi ${item.icon}`} />
                <span>{item.label}</span>
              </NavLink>
            )
          ))}
        </nav>
        <div className="side-user">
          <span className="side-avatar">{(user?.name || 'U').slice(0, 1)}</span>
          <div>
            <strong>{user?.name}</strong>
            <small>{user?.role}</small>
          </div>
        </div>
      </aside>
      <main className="dash-main">
        <div className="dash-top">
          <div className="d-flex align-items-center gap-2">
            <button type="button" className="icon-btn d-lg-none" aria-label="Open menu" onClick={() => setOpen(true)}>
              <i className="bi bi-list" />
            </button>
            <h1>{title}</h1>
          </div>
          <div className="d-flex align-items-center gap-2 position-relative">
            {user?.role === 'student' && (
              <div className="position-relative">
                <button type="button" className="icon-btn" aria-label="Notifications" onClick={() => { setNotesOpen((value) => !value); setAccountOpen(false); }}>
                  <i className="bi bi-bell" />
                  {notes.length > 0 && <span className="note-dot" />}
                </button>
                {notesOpen && (
                  <div className="menu-pop">
                    {notes.slice(0, 6).map((note) => (
                      <div key={note.id} className="px-2 py-2 border-bottom">
                        <strong className="d-block">{note.title}</strong>
                        <small>{note.body}</small>
                      </div>
                    ))}
                    {notes.length === 0 && <div className="px-2 py-2 text-secondary small">No notifications yet.</div>}
                  </div>
                )}
              </div>
            )}
            <div className="position-relative">
              <button type="button" className="icon-btn" aria-label="Account menu" onClick={() => { setAccountOpen((value) => !value); setNotesOpen(false); }}>
                <i className="bi bi-person" />
              </button>
              {accountOpen && (
                <div className="menu-pop">
                  <div className="px-2 py-2">
                    <strong>{user?.name}</strong>
                    <small>{user?.email}</small>
                  </div>
                  <Link to={profile} onClick={() => setAccountOpen(false)}>Profile & settings</Link>
                  <button type="button" onClick={async () => { await logout(); navigate('/'); }}>Log out</button>
                </div>
              )}
            </div>
          </div>
        </div>
        {children}
      </main>
    </div>
  );
}
