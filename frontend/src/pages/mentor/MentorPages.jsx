import { useEffect, useState } from 'react';
import { useParams } from 'react-router-dom';
import api, { errMsg, statusClass } from '../../api';
import DashLayout from '../../components/DashLayout';
import Seo from '../../components/Seo';

const items = [
  { to: '/mentor', label: 'Dashboard', icon: 'bi-grid', end: true },
  { to: '/mentor/batches', label: 'Batches', icon: 'bi-collection' },
  { to: '/mentor/submissions', label: 'Submissions', icon: 'bi-inboxes' },
  { to: '/mentor/projects', label: 'Projects', icon: 'bi-kanban' },
];

function Shell({ title, children }) {
  return <DashLayout title={title} items={items}><Seo title={title} /><div>{children}</div></DashLayout>;
}

export function MentorDashboard() {
  const [data, setData] = useState(null);
  const [error, setError] = useState('');
  useEffect(() => {
    api.get('/mentor/dashboard').then((res) => setData(res.data.data)).catch((e) => setError(errMsg(e)));
  }, []);
  return (
    <Shell title="Mentor desk">
      {error && <div className="alert alert-warning">{error}</div>}
      {data && (
        <div className="row g-3">
          {[
            ['Assigned batches', data.batches],
            ['Students', data.students],
            ['Assignments to review', data.pending_assignments],
            ['Projects to review', data.pending_projects],
          ].map(([label, value]) => (
            <div className="col-6 col-lg-3" key={label}><div className="widget"><div className="label">{label}</div><div className="value">{value}</div></div></div>
          ))}
        </div>
      )}
    </Shell>
  );
}

export function MentorBatches() {
  const [rows, setRows] = useState([]);
  useEffect(() => { api.get('/mentor/batches').then((res) => setRows(res.data.data)); }, []);
  return (
    <Shell title="Assigned batches">
      <div className="row g-3">
        {rows.map((batch) => (
          <div className="col-md-6" key={batch.id}>
            <article className="panel p-3">
              <h2 className="h5">{batch.name}</h2>
              <p className="mb-1">{batch.program}</p>
              <p className="small text-secondary">{batch.start_date} to {batch.end_date} · {batch.students} students</p>
              <a className="btn btn-line btn-sm" href={`/mentor/batches/${batch.id}`}>Open roster</a>
            </article>
          </div>
        ))}
        {rows.length === 0 && <div className="empty">No batches are assigned to you yet.</div>}
      </div>
    </Shell>
  );
}

export function MentorRoster() {
  const { id } = useParams();
  const [data, setData] = useState(null);
  const [error, setError] = useState('');
  const load = () => api.get(`/mentor/batches/${id}`).then((res) => setData(res.data.data)).catch((e) => setError(errMsg(e)));
  useEffect(() => { load(); }, [id]);

  async function recommend(enrollmentId) {
    const note = window.prompt('Recommendation note');
    if (!note) return;
    await api.post(`/mentor/enrollments/${enrollmentId}/recommend`, { note });
    load();
  }

  return (
    <Shell title={data ? data.batch.name : 'Batch'}>
      {error && <div className="alert alert-warning">{error}</div>}
      <div className="table-card">
        <table className="table">
          <thead><tr><th>Student</th><th>Progress</th><th>Payment</th><th>Recommended</th><th></th></tr></thead>
          <tbody>
            {(data?.students || []).map((student) => (
              <tr key={student.id}>
                <td>{student.name}<div className="small text-secondary">{student.email}</div></td>
                <td>{student.progress}%</td>
                <td>{student.payment_status}</td>
                <td>{student.recommended ? 'Yes' : 'No'}</td>
                <td><button className="btn btn-navy btn-sm" onClick={() => recommend(student.id)}>Recommend</button></td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </Shell>
  );
}

function ReviewForm({ endpoint, onDone }) {
  const [form, setForm] = useState({ marks: '', comments: '', status: 'approved', allow_resubmit: false });
  return (
    <form className="row g-2 mt-2" onSubmit={async (e) => {
      e.preventDefault();
      await api.post(endpoint, form);
      onDone();
    }}>
      <div className="col-md-2"><input className="form-control" type="number" placeholder="Marks" required value={form.marks} onChange={(e) => setForm({ ...form, marks: e.target.value })} /></div>
      <div className="col-md-3">
        <select className="form-select" value={form.status} onChange={(e) => setForm({ ...form, status: e.target.value })}>
          <option value="approved">Approve</option>
          <option value="rejected">Reject</option>
          <option value="corrections">Request corrections</option>
        </select>
      </div>
      <div className="col-md-5"><input className="form-control" placeholder="Comments" required value={form.comments} onChange={(e) => setForm({ ...form, comments: e.target.value })} /></div>
      <div className="col-md-2"><button className="btn btn-navy w-100">Save</button></div>
    </form>
  );
}

export function MentorSubmissions() {
  const [rows, setRows] = useState([]);
  const [error, setError] = useState('');
  const load = () => api.get('/mentor/submissions').then((res) => setRows(res.data.data)).catch((e) => setError(errMsg(e)));
  useEffect(() => { load(); }, []);
  return (
    <Shell title="Assignment submissions">
      {error && <div className="alert alert-warning">{error}</div>}
      {rows.map((row) => (
        <article key={row.id} className="panel p-3 mb-3">
          <div className="d-flex justify-content-between"><strong>{row.assignment}</strong><span className={statusClass(row.status)}>{row.status}</span></div>
          <div className="small text-secondary">{row.student} · {row.program}</div>
          <p className="mb-1">{row.description}</p>
          {row.github_url && <a href={row.github_url} target="_blank" rel="noreferrer">{row.github_url}</a>}
          {row.file_url && <div><a href={row.file_url} target="_blank" rel="noreferrer">Download file</a></div>}
          <ReviewForm endpoint={`/mentor/submissions/${row.id}/review`} onDone={load} />
        </article>
      ))}
      {rows.length === 0 && <div className="empty">Nothing waiting for review.</div>}
    </Shell>
  );
}

export function MentorProjects() {
  const [rows, setRows] = useState([]);
  const load = () => api.get('/mentor/projects').then((res) => setRows(res.data.data));
  useEffect(() => { load(); }, []);
  return (
    <Shell title="Project submissions">
      {rows.map((row) => (
        <article key={row.id} className="panel p-3 mb-3">
          <div className="d-flex justify-content-between"><strong>{row.title}</strong><span className={statusClass(row.status)}>{row.status}</span></div>
          <div className="small text-secondary">{row.student} · {row.program}</div>
          <p>{row.description}</p>
          <a href={row.github_url} target="_blank" rel="noreferrer">{row.github_url}</a>
          {row.demo_url && <> · <a href={row.demo_url} target="_blank" rel="noreferrer">Demo</a></>}
          <ReviewForm endpoint={`/mentor/projects/${row.id}/review`} onDone={load} />
        </article>
      ))}
      {rows.length === 0 && <div className="empty">No project submissions.</div>}
    </Shell>
  );
}
