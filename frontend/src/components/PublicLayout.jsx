import { useState } from 'react';
import { Link, NavLink, Outlet } from 'react-router-dom';
import { useAuth } from '../AuthContext';
import BrandMark from './BrandMark';

const links = [
  ['/', 'Home'],
  ['/programs', 'Internship Programs'],
  ['/#how', 'How It Works'],
  ['/about', 'About Us'],
  ['/contact', 'Contact'],
];

export default function PublicLayout({ settings }) {
  const { user } = useAuth();
  const [open, setOpen] = useState(false);
  const phone = (settings?.phone || '919974814949').replace(/\D/g, '');
  const home = user?.role === 'admin' ? '/admin' : user?.role === 'mentor' ? '/mentor' : '/student';

  return (
    <>
      <header className="site-nav">
        <div className="container nav-bar">
          <Link to="/" className="brand" onClick={() => setOpen(false)}>
            <BrandMark />
            <span>
              <strong>Tech Inclusive</strong>
              <small>Internship Hub</small>
            </span>
          </Link>
          <nav className="d-none d-lg-flex align-items-center gap-1">
            {links.map(([to, label]) => (
              to.startsWith('/#')
                ? <a key={to} href={to} className="nav-link-quiet">{label}</a>
                : <NavLink key={to} to={to} end={to === '/'} className="nav-link-quiet">{label}</NavLink>
            ))}
          </nav>
          <div className="d-flex align-items-center gap-2">
            {user ? (
              <Link to={home} className="btn btn-navy btn-sm">Dashboard</Link>
            ) : (
              <>
                <Link to="/login" className="btn btn-line btn-sm d-none d-sm-inline-flex">Login</Link>
                <Link to="/programs" className="btn btn-navy btn-sm">Explore Internships</Link>
              </>
            )}
            <button
              type="button"
              className="nav-toggle d-lg-none"
              aria-label={open ? 'Close menu' : 'Open menu'}
              aria-expanded={open}
              onClick={() => setOpen((value) => !value)}
            >
              <i className={`bi ${open ? 'bi-x-lg' : 'bi-list'}`} />
            </button>
          </div>
        </div>
        {open && (
          <nav className="mobile-nav d-lg-none">
            {links.map(([to, label]) => (
              to.startsWith('/#')
                ? <a key={to} href={to} className="nav-link-quiet" onClick={() => setOpen(false)}>{label}</a>
                : <NavLink key={to} to={to} end={to === '/'} className="nav-link-quiet" onClick={() => setOpen(false)}>{label}</NavLink>
            ))}
            {!user && <Link to="/login" className="nav-link-quiet" onClick={() => setOpen(false)}>Log in</Link>}
          </nav>
        )}
      </header>
      <Outlet />
      <footer className="site-footer">
        <div className="container">
          <div className="footer-top">
            <div>
              <div className="brand footer-brand">
                <BrandMark />
                <span>
                  <strong>Tech Inclusive</strong>
                  <small>Learn. Build. Get Certified.</small>
                </span>
              </div>
              <p className="footer-address">{settings?.address || '422, 4th Floor, B/H McDonald Complex, Orchid Plaza, Sama–Savli Road, Vadodara, Gujarat 390024'}</p>
            </div>
            <div>
              <h6>Explore</h6>
              <div className="d-grid gap-2">
                <Link to="/programs">Internship programs</Link>
                <Link to="/internship/vadodara">Vadodara</Link>
                <Link to="/internship/ahmedabad">Ahmedabad</Link>
                <Link to="/internship/surat">Surat</Link>
                <Link to="/internship/rajkot">Rajkot</Link>
                <Link to="/internship/anand">Anand</Link>
              </div>
            </div>
            <div>
              <h6>Contact</h6>
              <div className="d-grid gap-2">
                <a href={`mailto:${settings?.email || 'info@techinclusive.com'}`}>{settings?.email || 'info@techinclusive.com'}</a>
                <a href={`tel:+${phone}`}>+{phone}</a>
                <span>Mon–Sat, 10:00 AM – 7:00 PM IST</span>
              </div>
            </div>
            <div>
              <h6>Account</h6>
              <div className="d-grid gap-2">
                <Link to="/login">Student login</Link>
                <Link to="/register">Register</Link>
                <Link to="/contact">Enquire</Link>
              </div>
            </div>
          </div>
          <div className="footer-bottom">
            <span>© {new Date().getFullYear()} Tech Inclusive. Vadodara.</span>
            <span>Virtual internships for students across Gujarat and India.</span>
          </div>
        </div>
      </footer>
      <a
        className="wa-float"
        href={`https://wa.me/${phone}?text=${encodeURIComponent('Hello Tech Inclusive, I would like to enquire about a virtual internship.')}`}
        target="_blank"
        rel="noreferrer"
        aria-label="WhatsApp enquiry"
      >
        <i className="bi bi-whatsapp" />
      </a>
    </>
  );
}
