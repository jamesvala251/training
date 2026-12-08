import { Link, NavLink, Outlet } from 'react-router-dom';
import { useAuth } from '../AuthContext';

const links = [
  ['/programs', 'Programs'],
  ['/about', 'About'],
  ['/contact', 'Contact'],
];

export default function PublicLayout({ settings }) {
  const { user } = useAuth();
  const phone = (settings?.phone || '919974814949').replace(/\D/g, '');
  const home = user?.role === 'admin' ? '/admin' : user?.role === 'mentor' ? '/mentor' : '/student';

  return (
    <>
      <header className="site-nav">
        <div className="container d-flex align-items-center justify-content-between py-3 gap-3">
          <Link to="/" className="d-flex align-items-center gap-2">
            <span className="brand-mark">TI</span>
            <span>
              <strong className="d-block lh-1">Tech Inclusive</strong>
              <small className="text-secondary">Internship Hub</small>
            </span>
          </Link>
          <nav className="d-none d-lg-flex align-items-center gap-4">
            {links.map(([to, label]) => (
              <NavLink key={to} to={to} className="nav-link-quiet">{label}</NavLink>
            ))}
          </nav>
          <div className="d-flex gap-2">
            {user ? (
              <Link to={home} className="btn btn-navy btn-sm">Dashboard</Link>
            ) : (
              <>
                <Link to="/login" className="btn btn-line btn-sm">Log in</Link>
                <Link to="/register" className="btn btn-navy btn-sm">Apply</Link>
              </>
            )}
          </div>
        </div>
      </header>
      <Outlet />
      <footer className="site-footer">
        <div className="container">
          <div className="row g-4">
            <div className="col-md-4">
              <h6>Tech Inclusive</h6>
              <p className="mb-2">Learn. Build. Get Certified.</p>
              <p className="mb-0 small">{settings?.address || '422, 4th Floor, B/H McDonald Complex, Orchid Plaza, Sama–Savli Road, Vadodara, Gujarat 390024'}</p>
            </div>
            <div className="col-md-3">
              <h6>Explore</h6>
              <div className="d-grid gap-1 small">
                <Link to="/programs">Internship programs</Link>
                <Link to="/internship/vadodara">Vadodara</Link>
                <Link to="/internship/ahmedabad">Ahmedabad</Link>
                <Link to="/internship/surat">Surat</Link>
                <Link to="/internship/rajkot">Rajkot</Link>
                <Link to="/internship/anand">Anand</Link>
              </div>
            </div>
            <div className="col-md-3">
              <h6>Contact</h6>
              <div className="d-grid gap-1 small">
                <a href={`mailto:${settings?.email || 'info@techinclusive.com'}`}>{settings?.email || 'info@techinclusive.com'}</a>
                <a href={`tel:+${phone}`}>+{phone}</a>
                <span>Mon–Sat, 10:00 AM – 7:00 PM IST</span>
              </div>
            </div>
            <div className="col-md-2">
              <h6>Account</h6>
              <div className="d-grid gap-1 small">
                <Link to="/login">Student login</Link>
                <Link to="/register">Register</Link>
                <Link to="/contact">Enquire</Link>
              </div>
            </div>
          </div>
          <hr className="border-secondary my-4" />
          <div className="d-flex justify-content-between small flex-wrap gap-2">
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
