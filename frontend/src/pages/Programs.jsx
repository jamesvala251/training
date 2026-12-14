import { useEffect, useMemo, useState } from 'react';
import { Link } from 'react-router-dom';
import api, { errMsg, inr } from '../api';
import Seo from '../components/Seo';

function categoryOf(program) {
  const text = `${program.title} ${program.summary}`.toLowerCase();
  const has = (word) => new RegExp(`\\b${word}\\b`, 'i').test(text);
  if (has('security')) return 'Security';
  if (has('design') || has('ui') || has('ux')) return 'Design';
  if (has('flutter') || has('mobile')) return 'Mobile';
  if (has('data') || has('machine') || has('python') || has('ai')) return 'Data & AI';
  return 'Software';
}

export default function Programs() {
  const [programs, setPrograms] = useState([]);
  const [ready, setReady] = useState(false);
  const [error, setError] = useState('');
  const [technology, setTechnology] = useState('');
  const [duration, setDuration] = useState('all');
  const [category, setCategory] = useState('all');

  useEffect(() => {
    api.get('/programs').then((res) => setPrograms(res.data.data || [])).catch((e) => setError(errMsg(e))).finally(() => setReady(true));
  }, []);

  const durations = useMemo(() => [...new Set(programs.map((program) => program.duration_label || `${program.duration_weeks} weeks`))], [programs]);
  const categories = useMemo(() => [...new Set(programs.map(categoryOf))], [programs]);
  const visible = programs.filter((program) => {
    const label = program.duration_label || `${program.duration_weeks} weeks`;
    const haystack = `${program.title} ${program.summary}`.toLowerCase();
    return (!technology || haystack.includes(technology.toLowerCase()))
      && (duration === 'all' || label === duration)
      && (category === 'all' || categoryOf(program) === category);
  });

  return (
    <section className="section">
      <Seo title="Internship programs" description="Three-month virtual internship programs in web, React, Laravel, Python, AI, data, Flutter, UI/UX, cyber security and Java." />
      <div className="container">
        <div className="kicker">Catalog</div>
        <h1 className="display mb-2">Internship programs</h1>
        <p className="text-secondary col-lg-8 mb-0">Each program shows its duration, a short description and the current fee. Open a program to see the curriculum, project and enrolment details.</p>
        <div className="filters">
          <input className="form-control" placeholder="Filter by technology" value={technology} onChange={(e) => setTechnology(e.target.value)} />
          <select className="form-select" value={duration} onChange={(e) => setDuration(e.target.value)}>
            <option value="all">All durations</option>
            {durations.map((item) => <option key={item} value={item}>{item}</option>)}
          </select>
          <select className="form-select" value={category} onChange={(e) => setCategory(e.target.value)}>
            <option value="all">All categories</option>
            {categories.map((item) => <option key={item} value={item}>{item}</option>)}
          </select>
        </div>
        {error && <div className="alert alert-warning mt-3">{error}</div>}
        <div className="row g-3 mt-2">
          {visible.map((program) => (
            <div className="col-md-6 col-lg-4" key={program.id}>
              <article className="program-card">
                <div className="d-flex justify-content-between mb-3">
                  <span className="icon-blob"><i className={`bi ${program.icon || 'bi-code-slash'}`} /></span>
                  <span className="chip">{categoryOf(program)}</span>
                </div>
                <h2 className="h5">{program.title}</h2>
                <p className="text-secondary small flex-grow-1">{program.summary}</p>
                <div className="d-flex flex-wrap gap-2 mb-3">
                  <span className="chip">{program.duration_label || `${program.duration_weeks} weeks`}</span>
                  <span className="chip">{program.delivery_mode || 'Virtual / Online'}</span>
                </div>
                <div className="d-flex justify-content-between align-items-center">
                  <div className="price">{inr(program.fee)}</div>
                  <Link to={`/programs/${program.slug}`} className="btn btn-navy btn-sm">Explore Program</Link>
                </div>
              </article>
            </div>
          ))}
        </div>
        {!ready && <div className="loading-state">Loading programs…</div>}
        {ready && !error && visible.length === 0 && <div className="empty">No programs match those filters.</div>}
      </div>
    </section>
  );
}
