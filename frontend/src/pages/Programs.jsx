import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import api, { errMsg, inr } from '../api';
import Seo from '../components/Seo';

export default function Programs() {
  const [programs, setPrograms] = useState([]);
  const [error, setError] = useState('');

  useEffect(() => {
    api.get('/programs').then((res) => setPrograms(res.data.data)).catch((e) => setError(errMsg(e)));
  }, []);

  return (
    <section className="section">
      <Seo title="Internship programs" description="Virtual internship programs in web, React, Laravel, Python, AI, data, Flutter, UI/UX, cyber security and Java." />
      <div className="container">
        <div className="kicker">Catalog</div>
        <h1 className="display mb-2">Internship programs</h1>
        <p className="text-secondary col-lg-8">Each program lists the duration, skills, outcomes, project, prerequisites, fee and open batches. Apply from the program page after you register.</p>
        {error && <div className="alert alert-warning">{error}</div>}
        <div className="row g-3 mt-2">
          {programs.map((program) => (
            <div className="col-md-6 col-lg-4" key={program.id}>
              <article className="program-card">
                <div className="d-flex justify-content-between mb-3">
                  <span className="icon-blob"><i className={`bi ${program.icon || 'bi-code-slash'}`} /></span>
                  <span className="chip">{program.open_batches} open batch{program.open_batches === 1 ? '' : 'es'}</span>
                </div>
                <h2 className="h5">{program.title}</h2>
                <p className="text-secondary small">{program.summary}</p>
                <div className="d-flex justify-content-between align-items-center">
                  <div>
                    <div className="price">{inr(program.fee)}</div>
                    <div className="small text-secondary">{program.duration_weeks} weeks</div>
                  </div>
                  <Link to={`/programs/${program.slug}`} className="btn btn-navy btn-sm">View</Link>
                </div>
              </article>
            </div>
          ))}
        </div>
      </div>
    </section>
  );
}
