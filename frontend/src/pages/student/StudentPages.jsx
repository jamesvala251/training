import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import api, { errMsg, inr, saveFile, statusClass } from '../../api';
import { useAuth } from '../../AuthContext';
import DashLayout from '../../components/DashLayout';
import Seo from '../../components/Seo';

const items = [
  { to: '/student', label: 'Dashboard', icon: 'bi-grid', end: true },
  { to: '/student/learn', label: 'My Learning', icon: 'bi-book' },
  { to: '/student/internships', label: 'My Internship', icon: 'bi-mortarboard' },
  { to: '/student/offer-letter', label: 'Offer Letter', icon: 'bi-envelope-paper' },
  { to: '/student/materials', label: 'Learning Materials', icon: 'bi-journal' },
  { to: '/student/modules', label: 'Monthly Modules', icon: 'bi-calendar3' },
  { to: '/student/assignments', label: 'Assignments', icon: 'bi-clipboard-check' },
  { to: '/student/assessments', label: 'Assessments', icon: 'bi-patch-question' },
  { to: '/student/projects', label: 'Final Project', icon: 'bi-github' },
  { to: '/student/certificates', label: 'Completion Certificate', icon: 'bi-award' },
  { to: '/student/payments', label: 'Payment History', icon: 'bi-receipt' },
  { to: '/student/profile', label: 'My Profile', icon: 'bi-person' },
  { to: '/student/support', label: 'Support', icon: 'bi-life-preserver' },
];

function Shell({ title, children }) {
  return (
    <DashLayout title={title} items={items}>
      <Seo title={title} description="Student dashboard for the Tech Inclusive Internship Hub." />
      {children}
    </DashLayout>
  );
}

function useLoad(url) {
  const [data, setData] = useState(null);
  const [error, setError] = useState('');
  const reload = () => api.get(url).then((res) => setData(res.data)).catch((e) => setError(errMsg(e)));
  useEffect(() => { reload(); }, [url]);
  return { data, error, reload, setError };
}

export function StudentDashboard() {
  const { user } = useAuth();
  const { data, error } = useLoad('/student/dashboard');
  const dash = data?.data;
  return (
    <Shell title={`Welcome back, ${user?.name?.split(' ')[0] || 'there'}`}>
      {error && <div className="alert alert-warning">{error}</div>}
      {!dash ? <div className="loading-state">Loading your internship…</div> : (
        <>
          <div className="panel p-4 mb-4">
            <div className="kicker">Active internship</div>
            <h2 className="h4 mb-1">{dash.program || 'No program yet'}</h2>
            <p className="text-secondary mb-3">
              {dash.start_date || 'Start date pending'} to {dash.end_date || 'end date pending'}
              {' · '}{dash.remaining_days ?? '—'} days remaining
            </p>
            <div className="d-flex justify-content-between small mb-1"><span>Completion</span><strong>{dash.progress}%</strong></div>
            <div className="progress-thin mb-4"><span style={{ width: `${dash.progress || 0}%` }} /></div>
            <div className="row g-3">
              {(dash.months || []).map((month) => (
                <div className="col-md-4" key={month.month_number}>
                  <div className="small text-secondary">Month {String(month.month_number).padStart(2, '0')}</div>
                  <strong>{month.title}</strong>
                  <div className="progress-thin mt-2"><span style={{ width: `${month.percent}%` }} /></div>
                  <div className="small text-secondary mt-1">{month.percent}% · {month.completed}/{month.total || 0} modules</div>
                </div>
              ))}
            </div>
          </div>
          <div className="row g-3 mb-4">
            {[
              ['Internship Offer Letter', dash.offer_letter ? dash.offer_letter.reference_no : 'Available after verified payment', '/student/offer-letter'],
              ['My Learning', 'Lessons, notes and progress for your program', '/student/learn'],
              ['Assignments', `${dash.pending_assignments} pending · ${dash.completed_assignments} completed`, '/student/assignments'],
              ['Final Project', dash.project_status, '/student/projects'],
              ['Completion Certificate', dash.certificate_status, '/student/certificates'],
            ].map(([label, value, to]) => (
              <div className="col-md-6 col-xl-4" key={label}>
                <Link to={to} className="panel p-4 d-block h-100">
                  <div className="text-secondary small">{label}</div>
                  <div className="fw-semibold mt-1">{value}</div>
                </Link>
              </div>
            ))}
          </div>
          <div className="table-card">
            <table className="table">
              <thead><tr><th>Program</th><th>Batch</th><th>Starts</th><th>Ends</th><th>Progress</th></tr></thead>
              <tbody>
                {(dash.internships || []).map((row) => (
                  <tr key={row.id}>
                    <td><Link to={`/student/internships/${row.id}`}>{row.program}</Link></td>
                    <td>{row.batch || '—'}</td>
                    <td>{row.start_date || '—'}</td>
                    <td>{row.end_date || '—'}</td>
                    <td style={{ minWidth: 120 }}><div className="progress-thin"><span style={{ width: `${row.progress}%` }} /></div></td>
                  </tr>
                ))}
              </tbody>
            </table>
            {(dash.internships || []).length === 0 && <div className="empty">You have not applied yet. <Link to="/programs">Browse programs</Link>.</div>}
          </div>
        </>
      )}
    </Shell>
  );
}

export function OfferLetter() {
  const { data, error } = useLoad('/student/offer-letters');
  const rows = data?.data || [];
  const current = rows.find((row) => row.current);
  return (
    <Shell title="Offer letter">
      {error && <div className="alert alert-warning">{error}</div>}
      {current ? (
        <article className="panel p-4">
          <div className="kicker">Confirmed enrolment</div>
          <h2 className="h4">{current.reference_no}</h2>
          <p className="text-secondary">{current.program}<br />{current.start_date} to {current.end_date}<br />Issued {current.issue_date}</p>
          <p className="small">This letter confirms your internship. It is not an offer of employment.</p>
          <button className="btn btn-navy" onClick={() => saveFile(`/student/offer-letters/${current.id}/file`, `${current.reference_no}.pdf`)}>Download PDF</button>
        </article>
      ) : <div className="empty">Your offer letter is created after Razorpay, or the local demo payment, is verified.</div>}
      {rows.filter((row) => !row.current).length > 0 && <h2 className="h6 mt-4">Replaced letters</h2>}
      {rows.filter((row) => !row.current).map((row) => (
        <div key={row.id} className="small text-secondary">{row.reference_no} · replaced · issued {row.issue_date}</div>
      ))}
    </Shell>
  );
}

export function MonthlyModules() {
  const { data, error } = useLoad('/student/enrollments');
  const rows = data?.data || [];
  const active = rows.find((row) => row.status === 'active') || rows[0];
  const detail = useLoad(active ? `/student/enrollments/${active.id}` : '/student/enrollments');
  const modules = active ? (detail.data?.data?.modules || []) : [];
  return (
    <Shell title="Monthly modules">
      {error && <div className="alert alert-warning">{error}</div>}
      {[1, 2, 3].map((month) => (
        <section key={month} className="mb-4">
          <h2 className="h5">Month {month}</h2>
          {modules.filter((item) => Number(item.month_number) === month).map((item) => (
            <article key={item.id} className="panel p-3 mb-2">
              <strong>{item.title}</strong>
              <div className="small text-secondary">{item.description}</div>
              <div className="small mt-1">{item.completed ? 'Completed' : 'Not completed'}</div>
            </article>
          ))}
          {modules.filter((item) => Number(item.month_number) === month).length === 0 && <p className="text-secondary small">No modules in this month yet.</p>}
        </section>
      ))}
    </Shell>
  );
}

export function Internships() {
  const { data, error } = useLoad('/student/enrollments');
  const rows = data?.data || [];
  return (
    <Shell title="My Internships">
      {error && <div className="alert alert-warning">{error}</div>}
      <div className="row g-3">
        {rows.map((row) => (
          <div className="col-md-6" key={row.id}>
            <article className="panel p-4 h-100">
              <div className="d-flex justify-content-between">
                <h2 className="h5">{row.program.title}</h2>
                <span className={statusClass(row.status)}>{row.status}</span>
              </div>
              <p className="text-secondary small mb-2">{row.batch?.name || 'Batch not assigned'} · Payment {row.payment_status}</p>
              <div className="d-flex justify-content-between small mb-1"><span>Completion</span><strong>{row.progress_percent}%</strong></div>
              <div className="progress-thin mb-3"><span style={{ width: `${row.progress_percent}%` }} /></div>
              <CertificateStatus row={row} />
              <div className="d-flex gap-2">
                <Link className="btn btn-navy btn-sm" to={`/student/internships/${row.id}`}>Schedule</Link>
                {row.payment_status !== 'paid' && <Link className="btn btn-violet btn-sm" to={`/student/pay/${row.id}`}>Pay now</Link>}
              </div>
            </article>
          </div>
        ))}
      </div>
      {rows.length === 0 && <div className="empty">No applications yet.</div>}
    </Shell>
  );
}

export function InternshipDetail() {
  const { id } = useParams();
  const { data, error } = useLoad(`/student/enrollments/${id}`);
  const row = data?.data;
  return (
    <Shell title="Internship schedule">
      {error && <div className="alert alert-warning">{error}</div>}
      {row && (
        <>
          <p className="text-secondary">{row.program.title} · {row.start_date || 'Starts after payment'} to {row.end_date || '—'}</p>
          <div className="d-flex justify-content-between small mb-1"><span>Completion</span><strong>{row.progress_percent}%</strong></div>
          <div className="progress-thin mb-3"><span style={{ width: `${row.progress_percent || 0}%` }} /></div>
          <CertificateStatus row={row} />
          <div className="d-grid gap-2">
            {(row.modules || []).map((week) => (
              <article key={week.id} className="panel p-3 d-flex justify-content-between gap-3">
                <div>
                  <strong>Week {week.week_number}: {week.title}</strong>
                  <div className="small text-secondary">{week.description}</div>
                </div>
                <span className={statusClass(week.completed ? 'approved' : 'pending')}>{week.completed ? 'Done' : 'Open'}</span>
              </article>
            ))}
          </div>
        </>
      )}
    </Shell>
  );
}

export function Materials() {
  const { data, error, reload, setError } = useLoad('/student/materials');
  const rows = data?.data || [];

  async function complete(id) {
    try {
      await api.post(`/student/modules/${id}/complete`);
      reload();
    } catch (e) {
      setError(errMsg(e));
    }
  }

  return (
    <Shell title="Learning Materials">
      {error && <div className="alert alert-warning">{error}</div>}
      {rows.map((module) => (
        <article key={module.id} className="panel p-3 mb-3">
          <div className="d-flex justify-content-between">
            <h2 className="h6">Week {module.week_number}: {module.title}</h2>
            {!module.completed && <button className="btn btn-line btn-sm" onClick={() => complete(module.id)}>Mark complete</button>}
          </div>
          <ul className="mb-0">
            {(module.materials || []).map((item) => (
              <li key={item.id}>
                <span className="chip me-2">{item.type}</span>
                {item.file_url ? <a href={item.file_url} target="_blank" rel="noreferrer">{item.title}</a> : item.title}
                {item.external_url && <> · <a href={item.external_url} target="_blank" rel="noreferrer">Open link</a></>}
              </li>
            ))}
          </ul>
        </article>
      ))}
      {rows.length === 0 && <div className="empty">Materials appear after your enrolment is active.</div>}
    </Shell>
  );
}

export function Assignments() {
  const { data, error, reload, setError } = useLoad('/student/assignments');
  const rows = data?.data || [];

  async function submit(e, id) {
    e.preventDefault();
    const body = new FormData(e.target);
    try {
      await api.post(`/student/assignments/${id}/submit`, body);
      e.target.reset();
      reload();
    } catch (err) {
      setError(errMsg(err));
    }
  }

  return (
    <Shell title="Assignments">
      {error && <div className="alert alert-warning">{error}</div>}
      {rows.map((item) => (
        <article key={item.id} className="panel p-4 mb-3">
          <div className="d-flex justify-content-between">
            <h2 className="h5">{item.title}</h2>
            <span className={statusClass(item.submission?.status || 'pending')}>{item.submission ? (item.submission.status === 'needs_correction' ? 'Needs improvement' : item.submission.status.replaceAll('_', ' ')) : 'Not started'}</span>
          </div>
          <p>{item.description}</p>
          {item.objective && <p><strong>Objective. </strong>{item.objective}</p>}
          {item.requirements && <p className="small"><strong>Requirements. </strong>{item.requirements}</p>}
          {item.expected_output && <p className="small"><strong>Expected output. </strong>{item.expected_output}</p>}
          {item.criteria && <p className="small"><strong>Evaluation. </strong>{item.criteria}</p>}
          <p className="small text-secondary">Week {item.week_number} · Due {item.deadline} · {item.total_marks} marks<br />{item.instructions}</p>
          {item.submission_guidelines && <p className="small text-secondary">{item.submission_guidelines}</p>}
          {item.submission?.feedback && <div className="alert alert-light">Review: {item.submission.feedback} · Marks {item.submission.marks ?? '—'}</div>}
          {(!item.submission || item.submission.allow_resubmit || ['rejected', 'needs_correction', 'corrections'].includes(item.submission?.status)) && (
            <form className="row g-2" onSubmit={(e) => submit(e, item.id)}>
              <div className="col-md-4"><input className="form-control" name="github_url" placeholder="GitHub repository URL" /></div>
              <div className="col-md-4"><input className="form-control" name="live_url" placeholder="Live project URL" /></div>
              <div className="col-md-4"><input className="form-control" type="file" name="file" accept=".pdf,.zip,.doc,.docx" /></div>
              <div className="col-12"><textarea className="form-control" name="description" rows="2" placeholder="What did you build?" required /></div>
              <div className="col-12"><button className="btn btn-navy btn-sm">Submit</button></div>
            </form>
          )}
        </article>
      ))}
      {rows.length === 0 && <div className="empty">No assignments for your internship yet.</div>}
    </Shell>
  );
}

export function Projects() {
  const { data, error, reload, setError } = useLoad('/student/projects');
  const info = data?.data;

  async function submit(e) {
    e.preventDefault();
    try {
      await api.post('/student/projects', new FormData(e.target));
      reload();
    } catch (err) {
      setError(errMsg(err));
    }
  }

  return (
    <Shell title="Final project">
      {error && <div className="alert alert-warning">{error}</div>}
      {info?.brief && <div className="panel p-3 mb-3"><strong>Brief. </strong>{info.brief}</div>}
      {(info?.submissions || []).map((item) => (
        <article key={item.id} className="panel p-3 mb-3">
          <div className="d-flex justify-content-between"><h2 className="h6">{item.title}</h2><span className={statusClass(item.status)}>{item.status}</span></div>
          <p className="mb-1">{item.description}</p>
          <a href={item.github_url} target="_blank" rel="noreferrer">{item.github_url}</a>
          {item.feedback && <div className="small mt-2">Feedback: {item.feedback} · Marks {item.marks ?? '—'}</div>}
        </article>
      ))}
      <form className="form-card" onSubmit={submit}>
        <h2 className="h5">Submit final project</h2>
        <div className="row g-3">
          <div className="col-md-6"><label className="form-label">Enrolment</label>
            <select className="form-select" name="enrollment_id" required>
              {(info?.enrollments || []).map((row) => <option key={row.id} value={row.id}>{row.program}</option>)}
            </select>
          </div>
          <div className="col-md-6"><label className="form-label">Title</label><input className="form-control" name="title" required /></div>
          <div className="col-12"><label className="form-label">Description</label><textarea className="form-control" name="description" rows="3" required /></div>
          <div className="col-md-6"><label className="form-label">GitHub URL</label><input className="form-control" name="github_url" required /></div>
          <div className="col-md-6"><label className="form-label">Live project URL</label><input className="form-control" name="demo_url" /></div>
          <div className="col-12"><label className="form-label">Technology stack</label><input className="form-control" name="technology_stack" placeholder="React, Laravel, MySQL" required /></div>
          <div className="col-md-4"><label className="form-label">Screenshots</label><input className="form-control" type="file" name="screenshots[]" accept="image/*" multiple /></div>
          <div className="col-md-4"><label className="form-label">Report (PDF)</label><input className="form-control" type="file" name="report" accept="application/pdf" /></div>
          <div className="col-md-4"><label className="form-label">Presentation</label><input className="form-control" type="file" name="presentation" accept=".pdf,.ppt,.pptx" /></div>
          <div className="col-12"><button className="btn btn-violet">Submit project</button></div>
        </div>
      </form>
    </Shell>
  );
}

export function Feedback() {
  const { data, error } = useLoad('/student/feedback');
  const rows = data?.data || [];
  return (
    <Shell title="Mentor Feedback">
      {error && <div className="alert alert-warning">{error}</div>}
      {rows.map((item) => (
        <article key={item.id} className="panel p-3 mb-2">
          <div className="small text-secondary">{item.kind} · {item.mentor} · {item.created_at}</div>
          <strong>{item.title}</strong>
          <p className="mb-0">{item.comments} {item.marks != null && `· ${item.marks} marks`}</p>
        </article>
      ))}
      {rows.length === 0 && <div className="empty">Review notes appear here after an admin, or an optional mentor, evaluates your work.</div>}
    </Shell>
  );
}

function CertificateStatus({ row }) {
  if (row.certificate) {
    return (
      <div className="mb-3">
        <div className="small text-secondary">Certificate {row.certificate.certificate_id} · issued {row.certificate.issue_date}</div>
        <button className="btn btn-navy btn-sm mt-2" onClick={() => saveFile(row.certificate.download_url, `${row.certificate.certificate_id}.pdf`)}>Download certificate PDF</button>
      </div>
    );
  }
  const pending = row.certificate_pending || [];
  if (pending.length === 0) {
    return <p className="small text-secondary">The completion requirements are met. An administrator issues the certificate. Payment alone does not print one.</p>;
  }
  return (
    <div className="mb-3">
      <div className="small fw-semibold">Certificate not issued yet. Still required:</div>
      <ul className="small text-secondary mb-0">{pending.map((item) => <li key={item}>{item}</li>)}</ul>
    </div>
  );
}

export function Certificates() {
  const { data, error } = useLoad('/student/certificates');
  const rows = data?.data || [];
  const eligibility = data?.eligibility || [];
  return (
    <Shell title="Completion certificate">
      {error && <div className="alert alert-warning">{error}</div>}
      {eligibility.map((item) => (
        <article key={item.program} className="panel p-3 mb-3">
          <div className="d-flex justify-content-between small mb-1"><span>{item.program}</span><strong>{item.progress}%</strong></div>
          <div className="progress-thin mb-3"><span style={{ width: `${item.progress || 0}%` }} /></div>
          <CertificateStatus row={{ certificate: item.issued ? { certificate_id: item.certificate_id, issue_date: rows.find((row) => row.certificate_id === item.certificate_id)?.issue_date, download_url: rows.find((row) => row.certificate_id === item.certificate_id)?.download_url } : null, certificate_pending: item.pending }} />
        </article>
      ))}
      {rows.filter((item) => item.revoked).map((item) => (
        <article key={item.id} className="panel p-3 mb-2">
          <strong>{item.program}</strong>
          <div className="small text-secondary">{item.certificate_id} · {item.issue_date} · Revoked</div>
        </article>
      ))}
      {eligibility.length === 0 && rows.length === 0 && <div className="empty">A certificate appears after the modules, approved assignments, approved final project and program duration are complete, and an admin issues it. Payment does not print a certificate.</div>}
    </Shell>
  );
}

export function Payments() {
  const { data, error } = useLoad('/student/payments');
  const rows = data?.data || [];
  return (
    <Shell title="Payment History">
      {error && <div className="alert alert-warning">{error}</div>}
      <div className="table-card">
        <table className="table">
          <thead><tr><th>Receipt</th><th>Program</th><th>Amount</th><th>Status</th><th>Order</th><th></th></tr></thead>
          <tbody>
            {rows.map((row) => (
              <tr key={row.id}>
                <td>{row.receipt_no || '—'}</td>
                <td>{row.program}</td>
                <td>{inr(row.amount)}</td>
                <td><span className={statusClass(row.status)}>{row.status}</span></td>
                <td className="small">{row.razorpay_order_id}</td>
                <td>{row.status === 'paid' && <button className="btn btn-line btn-sm" onClick={() => saveFile(row.receipt_url, `${row.receipt_no || 'receipt'}.pdf`)}>Receipt</button>}</td>
              </tr>
            ))}
          </tbody>
        </table>
        {rows.length === 0 && <div className="empty">No payments yet.</div>}
      </div>
    </Shell>
  );
}

export function Pay() {
  const { id } = useParams();
  const [info, setInfo] = useState(null);
  const [coupon, setCoupon] = useState('');
  const [error, setError] = useState('');
  const [message, setMessage] = useState('');

  async function load(code = '') {
    const { data } = await api.post('/student/payments/order', { enrollment_id: Number(id), coupon_code: code || undefined });
    setInfo(data);
  }

  useEffect(() => {
    load().catch((e) => setError(errMsg(e)));
  }, [id]);

  async function pay() {
    setError('');
    if (info.demo) {
      if (!import.meta.env.DEV) {
        setError('Online payment is not available.');
        return;
      }
      try {
        const { data } = await api.post('/student/payments/demo', { payment_id: info.payment_id });
        setMessage(data.message);
      } catch (e) {
        setError(errMsg(e));
      }
      return;
    }
    if (!window.Razorpay) {
      await new Promise((resolve, reject) => {
        const script = document.createElement('script');
        script.src = 'https://checkout.razorpay.com/v1/checkout.js';
        script.onload = resolve;
        script.onerror = () => reject(new Error('Razorpay checkout failed to load.'));
        document.body.appendChild(script);
      }).catch((e) => { setError(e.message); });
      if (!window.Razorpay) return;
    }
    const checkout = new window.Razorpay({
      key: info.key,
      amount: info.amount_paise,
      currency: 'INR',
      name: 'Tech Inclusive',
      description: info.program,
      order_id: info.order_id,
      handler: async (response) => {
        try {
          const { data } = await api.post('/student/payments/verify', response);
          setMessage(data.message);
        } catch (e) {
          setError(errMsg(e));
        }
      },
      modal: { ondismiss: () => setError('Checkout closed before payment.') },
    });
    checkout.open();
  }

  return (
    <Shell title="Pay now">
      {error && <div className="alert alert-warning">{error}</div>}
      {message && <div className="alert alert-success">{message} <Link to="/student/internships">View internship</Link></div>}
      {info && (
        <div className="panel p-4 col-lg-6">
          <h2 className="h5">{info.program}</h2>
          <p>Fee {inr(info.fee)} {info.discount > 0 && <span>· Discount {inr(info.discount)}</span>}</p>
          <div className="price mb-3">{inr(info.amount)}</div>
          <div className="input-group mb-3">
            <input className="form-control" placeholder="Coupon code" value={coupon} onChange={(e) => setCoupon(e.target.value)} />
            <button className="btn btn-line" type="button" onClick={() => load(coupon).catch((e) => setError(errMsg(e)))}>Apply</button>
          </div>
          {info.demo && import.meta.env.DEV && <p className="small text-secondary">Razorpay keys are not configured, so this local server will confirm the order itself. Add live or test keys before taking real payments.</p>}
          <button className="btn btn-violet" onClick={pay} disabled={!!message}>Pay {inr(info.amount)}</button>
        </div>
      )}
    </Shell>
  );
}

export function Profile() {
  const { user, refresh } = useAuth();
  const [form, setForm] = useState(null);
  const [message, setMessage] = useState('');
  const [error, setError] = useState('');
  const [otp, setOtp] = useState('');

  useEffect(() => {
    api.get('/profile').then((res) => setForm(res.data.user)).catch((e) => setError(errMsg(e)));
  }, []);

  if (!form) return <Shell title="My Profile">{error || 'Loading…'}</Shell>;
  const set = (key) => (e) => setForm({ ...form, [key]: e.target.value });

  async function save(e) {
    e.preventDefault();
    try {
      const { data } = await api.put('/profile', form);
      refresh(data.user);
      setMessage('Profile saved.');
    } catch (err) {
      setError(errMsg(err));
    }
  }

  return (
    <Shell title="My Profile">
      {message && <div className="alert alert-success">{message}</div>}
      {error && <div className="alert alert-warning">{error}</div>}
      <form className="form-card" onSubmit={save}>
        <div className="row g-3">
          {['name', 'mobile', 'whatsapp', 'college_name', 'city', 'state', 'degree', 'branch', 'semester', 'graduation_year'].map((key) => (
            <div className="col-md-6" key={key}>
              <label className="form-label text-capitalize">{key.replaceAll('_', ' ')}</label>
              <input className="form-control" value={form[key] || ''} onChange={set(key)} />
            </div>
          ))}
          <div className="col-12"><button className="btn btn-navy">Save profile</button></div>
        </div>
      </form>
      <div className="panel p-3 mt-3">
        <strong>Verification</strong>
        <p className="small text-secondary mb-2">Email: {user?.email_verified ? 'verified' : 'pending'} · Mobile: {user?.mobile_verified ? 'verified' : 'pending'}</p>
        <div className="d-flex gap-2 flex-wrap">
          <button className="btn btn-line btn-sm" onClick={() => api.post('/email/resend').then((r) => setMessage(r.data.message)).catch((e) => setError(errMsg(e)))}>Resend email</button>
          <button className="btn btn-line btn-sm" onClick={() => api.post('/mobile/send-otp').then((r) => setMessage(r.data.message)).catch((e) => setError(errMsg(e)))}>Send mobile OTP</button>
          <input className="form-control form-control-sm" style={{ maxWidth: 140 }} placeholder="OTP" value={otp} onChange={(e) => setOtp(e.target.value)} />
          <button className="btn btn-navy btn-sm" onClick={() => api.post('/mobile/verify', { otp }).then((r) => { setMessage(r.data.message); refresh(r.data.user); }).catch((e) => setError(errMsg(e)))}>Verify</button>
        </div>
      </div>
    </Shell>
  );
}

export function Support() {
  const [form, setForm] = useState({ subject: 'Dashboard help', message: '' });
  const [notice, setNotice] = useState('');
  const [rows, setRows] = useState([]);

  useEffect(() => {
    api.get('/student/notifications').then((res) => setRows(res.data.data)).catch(() => {});
  }, []);

  async function submit(e) {
    e.preventDefault();
    const { data } = await api.post('/student/support', form);
    setNotice(data.message);
    setForm({ ...form, message: '' });
  }

  return (
    <Shell title="Support">
      {notice && <div className="alert alert-success">{notice}</div>}
      <form className="form-card mb-4" onSubmit={submit}>
        <input className="form-control mb-2" value={form.subject} onChange={(e) => setForm({ ...form, subject: e.target.value })} />
        <textarea className="form-control mb-2" rows="4" required value={form.message} onChange={(e) => setForm({ ...form, message: e.target.value })} />
        <button className="btn btn-navy">Send to Tech Inclusive</button>
      </form>
      <h2 className="h5">Notifications</h2>
      {rows.map((item) => (
        <article key={item.id} className="panel p-3 mb-2">
          <strong>{item.title}</strong>
          <div className="small text-secondary">{item.created_at}</div>
          <p className="mb-0">{item.body}</p>
        </article>
      ))}
      {rows.length === 0 && <div className="empty">No notifications yet.</div>}
    </Shell>
  );
}
