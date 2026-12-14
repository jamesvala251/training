import { useEffect, useState } from 'react';
import { Link, Navigate, useNavigate, useParams, useSearchParams } from 'react-router-dom';
import api, { errMsg } from '../api';
import { useAuth } from '../AuthContext';
import Seo from '../components/Seo';
import BrandMark from '../components/BrandMark';

const degrees = ['BE', 'BTech', 'BCA', 'MCA', 'BSc IT', 'BSc', 'MSc', 'Diploma', 'Other'];

function Shell({ children, title }) {
  return (
    <div className="auth-wrap">
      <aside className="auth-aside">
        <div>
          <BrandMark className="mb-4" />
          <h1 className="display" style={{ fontSize: '3rem' }}>{title}</h1>
          <p>Learn. Build. Get Certified. Virtual internships from Tech Inclusive, Vadodara.</p>
        </div>
        <p className="small mb-0">info@techinclusive.com · +91 99748 14949</p>
      </aside>
      <div className="d-flex align-items-center justify-content-center p-4">
        <div className="form-card w-100" style={{ maxWidth: 640 }}>{children}</div>
      </div>
    </div>
  );
}

export function Login() {
  const { login, user } = useAuth();
  const navigate = useNavigate();
  const [form, setForm] = useState({ email: '', password: '' });
  const [error, setError] = useState('');

  const destination = (account) => (
    account.must_change_password
      ? '/change-password'
      : account.role === 'admin' ? '/admin' : account.role === 'mentor' ? '/mentor' : '/student'
  );

  useEffect(() => {
    if (!user) return;
    navigate(destination(user), { replace: true });
  }, [user, navigate]);

  async function submit(e) {
    e.preventDefault();
    setError('');
    try {
      const next = await login(form);
      navigate(next.must_change_password ? '/change-password' : next.role === 'admin' ? '/admin' : next.role === 'mentor' ? '/mentor' : '/student');
    } catch (err) {
      setError(errMsg(err));
    }
  }

  return (
    <Shell title="Welcome back.">
      <Seo title="Log in" description="Log in to the Tech Inclusive Internship Hub." />
      <h2 className="h4 mb-3">Log in</h2>
      {error && <div className="alert alert-warning">{error}</div>}
      <form onSubmit={submit} className="d-grid gap-3">
        <input className="form-control" type="email" placeholder="Email" required value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} />
        <input className="form-control" type="password" placeholder="Password" required value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} />
        <button className="btn btn-navy">Log in</button>
        <div className="d-flex justify-content-between small">
          <Link to="/forgot-password">Forgot password</Link>
          <Link to="/register">Create a student account</Link>
        </div>
      </form>
    </Shell>
  );
}

export function Register() {
  const { register } = useAuth();
  const navigate = useNavigate();
  const [programs, setPrograms] = useState([]);
  const [error, setError] = useState('');
  const [form, setForm] = useState({
    name: '', email: '', mobile: '', whatsapp: '', college_name: '', city: '', state: 'Gujarat',
    degree: 'BTech', branch: '', semester: '', graduation_year: new Date().getFullYear() + 1,
    preferred_program_id: '', password: '', password_confirmation: '', consent: false,
  });

  useEffect(() => {
    api.get('/programs').then((res) => setPrograms(res.data.data)).catch(() => {});
  }, []);

  const set = (key) => (e) => setForm({ ...form, [key]: e.target.type === 'checkbox' ? e.target.checked : e.target.value });

  async function submit(e) {
    e.preventDefault();
    setError('');
    try {
      await register(form);
      navigate('/student');
    } catch (err) {
      setError(errMsg(err));
    }
  }

  return (
    <Shell title="Start with an honest profile.">
      <Seo title="Register" description="Register as a student for a Tech Inclusive virtual internship." />
      <h2 className="h4 mb-3">Student registration</h2>
      {error && <div className="alert alert-warning">{error}</div>}
      <form onSubmit={submit} className="row g-3">
        {[
          ['name', 'Full name', 'text'],
          ['email', 'Email', 'email'],
          ['mobile', 'Mobile number', 'tel'],
          ['whatsapp', 'WhatsApp number', 'tel'],
          ['college_name', 'College name', 'text'],
          ['city', 'City', 'text'],
          ['state', 'State', 'text'],
          ['branch', 'Branch', 'text'],
          ['semester', 'Current semester / year', 'text'],
        ].map(([key, label, type]) => (
          <div className="col-md-6" key={key}>
            <label className="form-label">{label}</label>
            <input className="form-control" type={type} required value={form[key]} onChange={set(key)} />
          </div>
        ))}
        <div className="col-md-6">
          <label className="form-label">Degree</label>
          <select className="form-select" value={form.degree} onChange={set('degree')}>
            {degrees.map((degree) => <option key={degree}>{degree}</option>)}
          </select>
        </div>
        <div className="col-md-6">
          <label className="form-label">Graduation year</label>
          <input className="form-control" type="number" required value={form.graduation_year} onChange={set('graduation_year')} />
        </div>
        <div className="col-md-6">
          <label className="form-label">Preferred program</label>
          <select className="form-select" required value={form.preferred_program_id} onChange={set('preferred_program_id')}>
            <option value="">Select</option>
            {programs.map((program) => <option key={program.id} value={program.id}>{program.title}</option>)}
          </select>
        </div>
        <div className="col-md-6">
          <label className="form-label">Password</label>
          <input className="form-control" type="password" minLength={8} required value={form.password} onChange={set('password')} />
        </div>
        <div className="col-md-6">
          <label className="form-label">Confirm password</label>
          <input className="form-control" type="password" required value={form.password_confirmation} onChange={set('password_confirmation')} />
        </div>
        <div className="col-12 form-check ms-2">
          <input className="form-check-input" type="checkbox" id="reg-consent" checked={form.consent} onChange={set('consent')} required />
          <label className="form-check-label" htmlFor="reg-consent">I consent to Tech Inclusive collecting this information to run my internship, payments, evaluation and certificate. I can ask for correction or deletion by writing to info@techinclusive.com.</label>
        </div>
        <div className="col-12 d-flex justify-content-between align-items-center">
          <button className="btn btn-violet">Create account</button>
          <Link to="/login">I already have an account</Link>
        </div>
      </form>
    </Shell>
  );
}

export function ForgotPassword() {
  const [email, setEmail] = useState('');
  const [notice, setNotice] = useState('');
  const [error, setError] = useState('');

  async function submit(e) {
    e.preventDefault();
    setError('');
    try {
      const { data } = await api.post('/forgot-password', { email });
      setNotice(data.message);
    } catch (err) {
      setError(errMsg(err));
    }
  }

  return (
    <Shell title="Reset access, not progress.">
      <Seo title="Forgot password" description="Reset your Tech Inclusive Internship Hub password." />
      <h2 className="h4 mb-3">Forgot password</h2>
      {notice && <div className="alert alert-success">{notice}</div>}
      {error && <div className="alert alert-warning">{error}</div>}
      <form onSubmit={submit} className="d-grid gap-3">
        <input className="form-control" type="email" required placeholder="Account email" value={email} onChange={(e) => setEmail(e.target.value)} />
        <button className="btn btn-navy">Send reset link</button>
        <Link to="/login">Back to login</Link>
      </form>
    </Shell>
  );
}

export function ResetPassword() {
  const { token } = useParams();
  const [params] = useSearchParams();
  const navigate = useNavigate();
  const [form, setForm] = useState({ email: params.get('email') || '', password: '', password_confirmation: '' });
  const [error, setError] = useState('');

  async function submit(e) {
    e.preventDefault();
    try {
      await api.post('/reset-password', { ...form, token });
      navigate('/login');
    } catch (err) {
      setError(errMsg(err));
    }
  }

  return (
    <Shell title="Choose a new password.">
      <Seo title="Reset password" description="Set a new password for your internship account." />
      <h2 className="h4 mb-3">Reset password</h2>
      {error && <div className="alert alert-warning">{error}</div>}
      <form onSubmit={submit} className="d-grid gap-3">
        <input className="form-control" type="email" required value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} />
        <input className="form-control" type="password" placeholder="New password" required value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} />
        <input className="form-control" type="password" placeholder="Confirm password" required value={form.password_confirmation} onChange={(e) => setForm({ ...form, password_confirmation: e.target.value })} />
        <button className="btn btn-navy">Update password</button>
      </form>
    </Shell>
  );
}

export function ChangePassword() {
  const { user, refresh } = useAuth();
  const navigate = useNavigate();
  const [form, setForm] = useState({ current_password: '', password: '', password_confirmation: '' });
  const [error, setError] = useState('');

  if (!user) return <Navigate to="/login" replace />;

  async function submit(e) {
    e.preventDefault();
    setError('');
    try {
      const { data } = await api.post('/password/change', form);
      refresh(data.user);
      navigate(data.user.role === 'admin' ? '/admin' : data.user.role === 'mentor' ? '/mentor' : '/student', { replace: true });
    } catch (err) {
      setError(errMsg(err));
    }
  }

  return (
    <Shell title="Choose a new password.">
      <Seo title="Change password" description="Replace the temporary Internship Hub password." />
      <h2 className="h4 mb-3">Change password</h2>
      <p className="text-secondary">This account is still using a seeded password. Set a new one before opening the dashboard.</p>
      {error && <div className="alert alert-warning">{error}</div>}
      <form onSubmit={submit} className="d-grid gap-3">
        <input className="form-control" type="password" placeholder="Current password" required value={form.current_password} onChange={(e) => setForm({ ...form, current_password: e.target.value })} />
        <input className="form-control" type="password" placeholder="New password" minLength={12} required value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} />
        <input className="form-control" type="password" placeholder="Confirm new password" required value={form.password_confirmation} onChange={(e) => setForm({ ...form, password_confirmation: e.target.value })} />
        <button className="btn btn-navy">Update password</button>
      </form>
    </Shell>
  );
}

export function VerifyEmail() {
  const { id, hash } = useParams();
  const [params] = useSearchParams();
  const [message, setMessage] = useState('Verifying your email…');

  useEffect(() => {
    api.get(`/email/verify/${id}/${hash}?${params.toString()}`)
      .then((res) => setMessage(res.data.message))
      .catch((err) => setMessage(errMsg(err)));
  }, [id, hash, params]);

  return (
    <Shell title="Email check.">
      <h2 className="h4">Email verification</h2>
      <p>{message}</p>
      <Link to="/login">Continue to login</Link>
    </Shell>
  );
}
