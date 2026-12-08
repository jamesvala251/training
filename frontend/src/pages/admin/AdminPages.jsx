import { useEffect, useState } from 'react';
import api, { errMsg, inr, saveFile, statusClass } from '../../api';
import DashLayout from '../../components/DashLayout';
import Seo from '../../components/Seo';

const items = [
  { to: '/admin', label: 'Dashboard', icon: 'bi-speedometer2', end: true },
  { to: '/admin/students', label: 'Students', icon: 'bi-people' },
  { to: '/admin/programs', label: 'Programs', icon: 'bi-collection' },
  { to: '/admin/batches', label: 'Batches', icon: 'bi-calendar-week' },
  { to: '/admin/mentors', label: 'Mentors', icon: 'bi-person-workspace' },
  { to: '/admin/materials', label: 'Materials', icon: 'bi-folder2-open' },
  { to: '/admin/assignments', label: 'Assignments', icon: 'bi-clipboard' },
  { to: '/admin/projects', label: 'Projects', icon: 'bi-kanban' },
  { to: '/admin/payments', label: 'Payments', icon: 'bi-credit-card' },
  { to: '/admin/coupons', label: 'Coupons', icon: 'bi-ticket' },
  { to: '/admin/certificates', label: 'Certificates', icon: 'bi-award' },
  { to: '/admin/testimonials', label: 'Testimonials', icon: 'bi-chat-quote' },
  { to: '/admin/enquiries', label: 'Enquiries', icon: 'bi-inbox' },
  { to: '/admin/notifications', label: 'Notifications', icon: 'bi-bell' },
  { to: '/admin/reports', label: 'Reports', icon: 'bi-bar-chart' },
  { to: '/admin/settings', label: 'Settings', icon: 'bi-gear' },
];

function Shell({ title, children }) {
  return <DashLayout title={title} items={items}><Seo title={`Admin · ${title}`} />{children}</DashLayout>;
}

function useRows(url) {
  const [rows, setRows] = useState([]);
  const [error, setError] = useState('');
  const [extra, setExtra] = useState({});
  const load = () => api.get(url).then((res) => {
    setRows(res.data.data || []);
    setExtra(res.data);
  }).catch((e) => setError(errMsg(e)));
  useEffect(() => { load(); }, [url]);
  return { rows, error, setError, load, extra };
}

export function AdminDashboard() {
  const [data, setData] = useState(null);
  useEffect(() => { api.get('/admin/dashboard').then((res) => setData(res.data.data)); }, []);
  const cards = data ? [
    ['Registered students', data.students],
    ['Active students', data.active_students],
    ['Enrolments', data.enrollments],
    ['Revenue', inr(data.revenue)],
    ['Pending payments', data.pending_payments],
    ['Active programs', data.programs],
    ['Active batches', data.batches],
    ['Certificates', data.certificates],
    ['Awaiting review', data.awaiting_review],
  ] : [];
  return (
    <Shell title="Studio overview">
      <div className="row g-3">
        {cards.map(([label, value]) => (
          <div className="col-6 col-lg-4" key={label}><div className="widget"><div className="label">{label}</div><div className="value">{value}</div></div></div>
        ))}
      </div>
    </Shell>
  );
}

export function AdminStudents() {
  const { rows, error, load } = useRows('/admin/students');
  return (
    <Shell title="Students">
      {error && <div className="alert alert-warning">{error}</div>}
      <button className="btn btn-line btn-sm mb-3" onClick={() => saveFile('/admin/students/export', 'tech-inclusive-students.csv')}>Export CSV</button>
      <div className="table-card">
        <table className="table">
          <thead><tr><th>Name</th><th>Email</th><th>College</th><th>City</th><th>Program</th><th></th></tr></thead>
          <tbody>
            {rows.map((row) => (
              <tr key={row.id}>
                <td>{row.name}</td>
                <td>{row.email}<div className="small">{row.mobile}</div></td>
                <td>{row.college_name}</td>
                <td>{row.city}</td>
                <td>{row.preferred_program}</td>
                <td><button className="btn btn-line btn-sm" onClick={async () => { await api.delete(`/admin/students/${row.id}`); load(); }}>Remove</button></td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </Shell>
  );
}

export function AdminPrograms() {
  const { rows, error, load, setError } = useRows('/admin/programs');
  const blank = { title: '', summary: '', description: '', duration_weeks: 4, fee: 2999, skills: '', outcomes: '', project_details: '', prerequisites: '', is_active: true, icon: 'bi-code-slash' };
  const [form, setForm] = useState(blank);

  async function save(e) {
    e.preventDefault();
    const payload = {
      ...form,
      skills: String(form.skills).split(',').map((s) => s.trim()).filter(Boolean),
      outcomes: String(form.outcomes).split('\n').map((s) => s.trim()).filter(Boolean),
      is_active: !!form.is_active,
    };
    try {
      if (form.id) await api.put(`/admin/programs/${form.id}`, payload);
      else await api.post('/admin/programs', payload);
      setForm(blank);
      load();
    } catch (err) {
      setError(errMsg(err));
    }
  }

  return (
    <Shell title="Programs">
      {error && <div className="alert alert-warning">{error}</div>}
      <form className="form-card mb-4" onSubmit={save}>
        <div className="row g-2">
          <div className="col-md-6"><input className="form-control" placeholder="Title" required value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} /></div>
          <div className="col-md-2"><input className="form-control" type="number" placeholder="Weeks" value={form.duration_weeks} onChange={(e) => setForm({ ...form, duration_weeks: e.target.value })} /></div>
          <div className="col-md-2"><input className="form-control" type="number" placeholder="Fee" value={form.fee} onChange={(e) => setForm({ ...form, fee: e.target.value })} /></div>
          <div className="col-md-2"><input className="form-control" placeholder="Icon class" value={form.icon || ''} onChange={(e) => setForm({ ...form, icon: e.target.value })} /></div>
          <div className="col-12"><input className="form-control" placeholder="Short summary" required value={form.summary} onChange={(e) => setForm({ ...form, summary: e.target.value })} /></div>
          <div className="col-12"><textarea className="form-control" placeholder="Description" rows="2" required value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} /></div>
          <div className="col-md-6"><input className="form-control" placeholder="Skills, comma separated" value={form.skills} onChange={(e) => setForm({ ...form, skills: e.target.value })} /></div>
          <div className="col-md-6"><input className="form-control" placeholder="Project details" value={form.project_details} onChange={(e) => setForm({ ...form, project_details: e.target.value })} /></div>
          <div className="col-md-6"><textarea className="form-control" placeholder="Outcomes, one per line" rows="2" value={form.outcomes} onChange={(e) => setForm({ ...form, outcomes: e.target.value })} /></div>
          <div className="col-md-6"><input className="form-control" placeholder="Prerequisites" value={form.prerequisites} onChange={(e) => setForm({ ...form, prerequisites: e.target.value })} /></div>
          <div className="col-12 form-check ms-2">
            <input className="form-check-input" type="checkbox" checked={!!form.is_active} id="active" onChange={(e) => setForm({ ...form, is_active: e.target.checked })} />
            <label htmlFor="active">Active</label>
          </div>
          <div className="col-12"><button className="btn btn-navy">{form.id ? 'Update program' : 'Add program'}</button></div>
        </div>
      </form>
      <div className="table-card">
        <table className="table">
          <thead><tr><th>Program</th><th>Fee</th><th>Weeks</th><th>Status</th><th></th></tr></thead>
          <tbody>
            {rows.map((row) => (
              <tr key={row.id}>
                <td>{row.title}</td>
                <td>{inr(row.fee)}</td>
                <td>{row.duration_weeks}</td>
                <td>{row.is_active ? 'Active' : 'Hidden'}</td>
                <td className="text-nowrap">
                  <button className="btn btn-line btn-sm me-1" onClick={() => setForm({ ...row, skills: (row.skills || []).join(', '), outcomes: (row.outcomes || []).join('\n') })}>Edit</button>
                  <button className="btn btn-line btn-sm" onClick={async () => { await api.put(`/admin/programs/${row.id}`, { ...row, is_active: !row.is_active }); load(); }}>{row.is_active ? 'Hide' : 'Show'}</button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </Shell>
  );
}

export function AdminBatches() {
  const { rows, error, extra, load, setError } = useRows('/admin/batches');
  const [form, setForm] = useState({ name: '', program_id: '', mentor_id: '', start_date: '', end_date: '', enrollment_deadline: '', max_students: 30, status: 'open' });
  const set = (key) => (e) => setForm({ ...form, [key]: e.target.value });
  return (
    <Shell title="Batches">
      {error && <div className="alert alert-warning">{error}</div>}
      <form className="form-card mb-4" onSubmit={async (e) => {
        e.preventDefault();
        try {
          await api.post('/admin/batches', form);
          load();
        } catch (err) { setError(errMsg(err)); }
      }}>
        <div className="row g-2">
          <div className="col-md-4"><input className="form-control" placeholder="Batch name" required value={form.name} onChange={set('name')} /></div>
          <div className="col-md-4">
            <select className="form-select" required value={form.program_id} onChange={set('program_id')}>
              <option value="">Program</option>
              {(extra.programs || []).map((p) => <option key={p.id} value={p.id}>{p.title}</option>)}
            </select>
          </div>
          <div className="col-md-4">
            <select className="form-select" required value={form.mentor_id} onChange={set('mentor_id')}>
              <option value="">Mentor</option>
              {(extra.mentors || []).map((p) => <option key={p.id} value={p.id}>{p.name}</option>)}
            </select>
          </div>
          <div className="col-md-3"><input className="form-control" type="date" required value={form.start_date} onChange={set('start_date')} /></div>
          <div className="col-md-3"><input className="form-control" type="date" required value={form.end_date} onChange={set('end_date')} /></div>
          <div className="col-md-3"><input className="form-control" type="date" required value={form.enrollment_deadline} onChange={set('enrollment_deadline')} /></div>
          <div className="col-md-3"><input className="form-control" type="number" value={form.max_students} onChange={set('max_students')} /></div>
          <div className="col-12"><button className="btn btn-navy">Create batch</button></div>
        </div>
      </form>
      <div className="table-card">
        <table className="table">
          <thead><tr><th>Batch</th><th>Program</th><th>Mentor</th><th>Dates</th><th>Seats</th></tr></thead>
          <tbody>
            {rows.map((row) => (
              <tr key={row.id}><td>{row.name}</td><td>{row.program}</td><td>{row.mentor}</td><td>{row.start_date} – {row.end_date}</td><td>{row.enrolled}/{row.max_students}</td></tr>
            ))}
          </tbody>
        </table>
      </div>
    </Shell>
  );
}

export function AdminMentors() {
  const { rows, error, load, setError } = useRows('/admin/mentors');
  const [form, setForm] = useState({ name: '', email: '', password: '', designation: '', expertise: '', bio: '' });
  const set = (key) => (e) => setForm({ ...form, [key]: e.target.value });
  return (
    <Shell title="Mentors">
      {error && <div className="alert alert-warning">{error}</div>}
      <form className="form-card mb-4 row g-2" onSubmit={async (e) => {
        e.preventDefault();
        try { await api.post('/admin/mentors', form); setForm({ name: '', email: '', password: '', designation: '', expertise: '', bio: '' }); load(); }
        catch (err) { setError(errMsg(err)); }
      }}>
        <div className="col-md-4"><input className="form-control" placeholder="Name" required value={form.name} onChange={set('name')} /></div>
        <div className="col-md-4"><input className="form-control" type="email" placeholder="Email" required value={form.email} onChange={set('email')} /></div>
        <div className="col-md-4"><input className="form-control" type="password" placeholder="Temporary password" required value={form.password} onChange={set('password')} /></div>
        <div className="col-md-6"><input className="form-control" placeholder="Designation" value={form.designation} onChange={set('designation')} /></div>
        <div className="col-md-6"><input className="form-control" placeholder="Expertise" value={form.expertise} onChange={set('expertise')} /></div>
        <div className="col-12"><button className="btn btn-navy">Add mentor</button></div>
      </form>
      <div className="table-card"><table className="table"><thead><tr><th>Name</th><th>Email</th><th>Expertise</th></tr></thead><tbody>
        {rows.map((row) => <tr key={row.id}><td>{row.name}</td><td>{row.email}</td><td>{row.expertise}</td></tr>)}
      </tbody></table></div>
    </Shell>
  );
}

export function AdminMaterials() {
  const { rows, extra, error, load, setError } = useRows('/admin/materials');
  const [form, setForm] = useState({ module_id: '', title: '', type: 'notes', external_url: '', downloadable: true });
  return (
    <Shell title="Learning materials">
      {error && <div className="alert alert-warning">{error}</div>}
      <form className="form-card mb-3" onSubmit={async (e) => {
        e.preventDefault();
        const body = new FormData(e.target);
        try { await api.post('/admin/materials', body); load(); } catch (err) { setError(errMsg(err)); }
      }}>
        <div className="row g-2">
          <div className="col-md-4">
            <select className="form-select" name="module_id" required value={form.module_id} onChange={(e) => setForm({ ...form, module_id: e.target.value })}>
              <option value="">Module</option>
              {(extra.modules || []).map((m) => <option key={m.id} value={m.id}>{m.label}</option>)}
            </select>
          </div>
          <div className="col-md-4"><input className="form-control" name="title" placeholder="Title" required /></div>
          <div className="col-md-4">
            <select className="form-select" name="type" defaultValue="notes">
              {['pdf', 'video', 'tutorial', 'code', 'notes', 'reference'].map((type) => <option key={type}>{type}</option>)}
            </select>
          </div>
          <div className="col-md-6"><input className="form-control" name="external_url" placeholder="Video or source link" /></div>
          <div className="col-md-4"><input className="form-control" type="file" name="file" /></div>
          <div className="col-md-2"><button className="btn btn-navy w-100">Upload</button></div>
        </div>
      </form>
      {rows.map((row) => (
        <div key={row.id} className="panel p-2 mb-2 d-flex justify-content-between">
          <span><span className="chip me-2">{row.type}</span>{row.title}</span>
          <button className="btn btn-line btn-sm" onClick={async () => { await api.delete(`/admin/materials/${row.id}`); load(); }}>Delete</button>
        </div>
      ))}
    </Shell>
  );
}

export function AdminAssignments() {
  const { rows, extra, error, load, setError } = useRows('/admin/assignments');
  return (
    <Shell title="Assignments">
      {error && <div className="alert alert-warning">{error}</div>}
      <form className="form-card mb-3" onSubmit={async (e) => {
        e.preventDefault();
        try { await api.post('/admin/assignments', Object.fromEntries(new FormData(e.target).entries())); e.target.reset(); load(); }
        catch (err) { setError(errMsg(err)); }
      }}>
        <div className="row g-2">
          <div className="col-md-4"><input className="form-control" name="title" placeholder="Title" required /></div>
          <div className="col-md-4">
            <select className="form-select" name="batch_id" required>
              <option value="">Batch</option>
              {(extra.batches || []).map((b) => <option key={b.id} value={b.id}>{b.name}</option>)}
            </select>
          </div>
          <div className="col-md-2"><input className="form-control" name="week_number" type="number" min="1" placeholder="Week" required /></div>
          <div className="col-md-2"><input className="form-control" name="total_marks" type="number" placeholder="Marks" required /></div>
          <div className="col-md-6"><input className="form-control" name="deadline" type="date" required /></div>
          <div className="col-md-6"><input className="form-control" name="criteria" placeholder="Evaluation criteria" required /></div>
          <div className="col-12"><textarea className="form-control" name="description" placeholder="Description" required /></div>
          <div className="col-12"><textarea className="form-control" name="instructions" placeholder="Instructions" required /></div>
          <div className="col-12"><button className="btn btn-navy">Create assignment</button></div>
        </div>
      </form>
      {rows.map((row) => <article key={row.id} className="panel p-3 mb-2"><strong>{row.title}</strong><div className="small text-secondary">{row.batch} · Week {row.week_number} · Due {row.deadline}</div></article>)}
    </Shell>
  );
}

export function AdminProjects() {
  const { rows, error, load } = useRows('/admin/project-submissions');
  return (
    <Shell title="Project evaluation">
      {error && <div className="alert alert-warning">{error}</div>}
      {rows.map((row) => (
        <article key={row.id} className="panel p-3 mb-2">
          <div className="d-flex justify-content-between"><strong>{row.title}</strong><span className={statusClass(row.status)}>{row.status}</span></div>
          <div className="small">{row.student} · {row.program} · {row.marks ?? 'unmarked'}</div>
          <a href={row.github_url} target="_blank" rel="noreferrer">{row.github_url}</a>
          {row.status === 'approved' && <div className="mt-2"><button className="btn btn-violet btn-sm" onClick={async () => { await api.post(`/admin/certificates/issue`, { enrollment_id: row.enrollment_id }); load(); }}>Issue certificate if eligible</button></div>}
        </article>
      ))}
    </Shell>
  );
}

export function AdminPayments() {
  const { rows, error } = useRows('/admin/payments');
  return (
    <Shell title="Payments">
      {error && <div className="alert alert-warning">{error}</div>}
      <div className="table-card"><table className="table"><thead><tr><th>Student</th><th>Program</th><th>Amount</th><th>Status</th><th>Order</th><th>Payment</th></tr></thead><tbody>
        {rows.map((row) => <tr key={row.id}><td>{row.student}</td><td>{row.program}</td><td>{inr(row.amount)}</td><td>{row.status}</td><td className="small">{row.razorpay_order_id}</td><td className="small">{row.razorpay_payment_id || '—'}</td></tr>)}
      </tbody></table></div>
    </Shell>
  );
}

export function AdminCoupons() {
  const { rows, extra, error, load, setError } = useRows('/admin/coupons');
  return (
    <Shell title="Coupons">
      {error && <div className="alert alert-warning">{error}</div>}
      <form className="form-card mb-3 row g-2" onSubmit={async (e) => {
        e.preventDefault();
        try { await api.post('/admin/coupons', Object.fromEntries(new FormData(e.target).entries())); e.target.reset(); load(); }
        catch (err) { setError(errMsg(err)); }
      }}>
        <div className="col-md-3"><input className="form-control" name="code" placeholder="CODE" required /></div>
        <div className="col-md-2"><select className="form-select" name="type"><option value="percent">Percent</option><option value="flat">Flat ₹</option></select></div>
        <div className="col-md-2"><input className="form-control" name="value" type="number" placeholder="Value" required /></div>
        <div className="col-md-3"><select className="form-select" name="program_id"><option value="">Any program</option>{(extra.programs || []).map((p) => <option key={p.id} value={p.id}>{p.title}</option>)}</select></div>
        <div className="col-md-2"><button className="btn btn-navy w-100">Add</button></div>
      </form>
      {rows.map((row) => <div key={row.id} className="panel p-2 mb-2">{row.code} · {row.type} {row.value} · used {row.used_count}</div>)}
    </Shell>
  );
}

export function AdminCertificates() {
  const { rows, error, load, setError } = useRows('/admin/certificates');
  const [eligible, setEligible] = useState([]);
  useEffect(() => { api.get('/admin/certificates/eligible').then((res) => setEligible(res.data.data)); }, []);
  return (
    <Shell title="Certificates">
      {error && <div className="alert alert-warning">{error}</div>}
      <h2 className="h6">Eligible to issue</h2>
      {eligible.map((row) => (
        <div key={row.enrollment_id} className="panel p-2 mb-2 d-flex justify-content-between">
          <span>{row.student} · {row.program}</span>
          <button className="btn btn-violet btn-sm" onClick={async () => {
            try { await api.post('/admin/certificates/issue', { enrollment_id: row.enrollment_id }); load(); }
            catch (e) { setError(errMsg(e)); }
          }}>Issue</button>
        </div>
      ))}
      {eligible.length === 0 && <p className="text-secondary">No student currently meets the completion rules.</p>}
      <h2 className="h6 mt-4">Issued</h2>
      {rows.map((row) => (
        <article key={row.id} className="panel p-3 mb-2">
          <strong>{row.certificate_id}</strong> · {row.student} · {row.program}
          <div className="small">{row.revoked ? `Revoked: ${row.revoke_reason}` : 'Valid'}</div>
          <div className="d-flex gap-2 mt-2">
            <button className="btn btn-line btn-sm" onClick={() => saveFile(`/admin/certificates/${row.id}/file`, `${row.certificate_id}.pdf`)}>Download</button>
            {!row.revoked && <button className="btn btn-line btn-sm" onClick={async () => {
            const reason = window.prompt('Why is this certificate being revoked?');
            if (!reason) return;
            await api.post(`/admin/certificates/${row.id}/revoke`, { reason });
            load();
          }}>Revoke</button>}
          </div>
        </article>
      ))}
    </Shell>
  );
}

export function AdminTestimonials() {
  const { rows, error, load, setError } = useRows('/admin/testimonials');
  return (
    <Shell title="Testimonials">
      {error && <div className="alert alert-warning">{error}</div>}
      <p className="text-secondary">Publish a quote only when you have the student’s permission and they completed the internship.</p>
      <form className="form-card mb-3 row g-2" onSubmit={async (e) => {
        e.preventDefault();
        try { await api.post('/admin/testimonials', Object.fromEntries(new FormData(e.target).entries())); e.target.reset(); load(); }
        catch (err) { setError(errMsg(err)); }
      }}>
        <div className="col-md-4"><input className="form-control" name="name" placeholder="Student name" required /></div>
        <div className="col-md-4"><input className="form-control" name="role" placeholder="College / role" required /></div>
        <div className="col-md-4"><input className="form-control" name="program" placeholder="Program" /></div>
        <div className="col-12"><textarea className="form-control" name="content" placeholder="Their words" required /></div>
        <div className="col-12"><button className="btn btn-navy">Publish</button></div>
      </form>
      {rows.map((row) => <article key={row.id} className="panel p-3 mb-2">“{row.content}” — {row.name}</article>)}
    </Shell>
  );
}

export function AdminEnquiries() {
  const { rows, error, load } = useRows('/admin/enquiries');
  return (
    <Shell title="Contact enquiries">
      {error && <div className="alert alert-warning">{error}</div>}
      {rows.map((row) => (
        <article key={row.id} className="panel p-3 mb-2">
          <div className="d-flex justify-content-between"><strong>{row.subject}</strong><span className={statusClass(row.status)}>{row.status}</span></div>
          <div className="small text-secondary">{row.name} · {row.email} · {row.phone}</div>
          <p>{row.message}</p>
          {row.status !== 'closed' && <button className="btn btn-line btn-sm" onClick={async () => { await api.patch(`/admin/enquiries/${row.id}`, { status: 'closed' }); load(); }}>Mark closed</button>}
        </article>
      ))}
    </Shell>
  );
}

export function AdminNotifications() {
  const [form, setForm] = useState({ title: '', body: '', audience: 'students' });
  const [message, setMessage] = useState('');
  return (
    <Shell title="Notifications">
      {message && <div className="alert alert-success">{message}</div>}
      <form className="form-card" onSubmit={async (e) => {
        e.preventDefault();
        const { data } = await api.post('/admin/notifications', form);
        setMessage(data.message);
      }}>
        <input className="form-control mb-2" placeholder="Title" required value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} />
        <textarea className="form-control mb-2" rows="4" required value={form.body} onChange={(e) => setForm({ ...form, body: e.target.value })} />
        <select className="form-select mb-2" value={form.audience} onChange={(e) => setForm({ ...form, audience: e.target.value })}>
          <option value="students">All students</option>
          <option value="mentors">All mentors</option>
          <option value="active">Active enrolments</option>
        </select>
        <button className="btn btn-navy">Send in-app and email</button>
      </form>
    </Shell>
  );
}

export function AdminReports() {
  const [data, setData] = useState(null);
  useEffect(() => { api.get('/admin/reports').then((res) => setData(res.data.data)); }, []);
  if (!data) return <Shell title="Reports">Loading…</Shell>;
  return (
    <Shell title="Reports">
      <div className="row g-3">
        <div className="col-lg-6">
          <div className="panel p-3">
            <h2 className="h6">Revenue by program</h2>
            {data.revenue.map((row) => <div key={row.program} className="d-flex justify-content-between border-bottom py-2"><span>{row.program}</span><strong>{inr(row.total)}</strong></div>)}
          </div>
        </div>
        <div className="col-lg-6">
          <div className="panel p-3">
            <h2 className="h6">Enrolments</h2>
            {data.enrollments.map((row) => <div key={row.status} className="d-flex justify-content-between border-bottom py-2"><span>{row.status}</span><strong>{row.total}</strong></div>)}
          </div>
        </div>
      </div>
    </Shell>
  );
}

export function AdminSettings() {
  const [settings, setSettings] = useState(null);
  const [message, setMessage] = useState('');
  useEffect(() => { api.get('/admin/settings').then((res) => setSettings(res.data.data)); }, []);
  if (!settings) return <Shell title="Settings">Loading…</Shell>;
  return (
    <Shell title="Website settings">
      {message && <div className="alert alert-success">{message}</div>}
      <form className="form-card" onSubmit={async (e) => {
        e.preventDefault();
        const { data } = await api.put('/admin/settings', { settings });
        setMessage(data.message);
      }}>
        {Object.entries(settings).map(([key, value]) => (
          <div className="mb-2" key={key}>
            <label className="form-label">{key}</label>
            <input className="form-control" value={value ?? ''} onChange={(e) => setSettings({ ...settings, [key]: e.target.value })} />
          </div>
        ))}
        <button className="btn btn-navy">Save settings</button>
      </form>
    </Shell>
  );
}
