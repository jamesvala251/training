import { useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import api, { errMsg, inr } from '../api';
import { useAuth } from '../AuthContext';
import Seo from '../components/Seo';

export default function ProgramDetail() {
  const { slug } = useParams();
  const { user } = useAuth();
  const navigate = useNavigate();
  const [program, setProgram] = useState(null);
  const [error, setError] = useState('');
  const [message, setMessage] = useState('');

  useEffect(() => {
    api.get(`/programs/${slug}`).then((res) => setProgram(res.data.data)).catch((e) => setError(errMsg(e)));
  }, [slug]);

  async function apply() {
    if (!user) {
      navigate('/register', { state: { program: slug } });
      return;
    }
    if (user.role !== 'student') {
      setError('Apply from a student account.');
      return;
    }
    try {
      const { data } = await api.post('/student/enrollments', { program_id: program.id });
      setMessage(data.message);
      navigate(`/student/pay/${data.enrollment.id}`);
    } catch (e) {
      setError(errMsg(e));
    }
  }

  if (!program) {
    return <div className="container py-5">{error || 'Loading program…'}</div>;
  }

  return (
    <section className="section">
      <Seo title={program.title} description={program.summary} />
      <div className="container">
        <Link to="/programs" className="text-secondary small">All programs</Link>
        <div className="row g-4 mt-1">
          <div className="col-lg-8">
            <div className="kicker">{program.duration_label || `${program.duration_weeks} weeks`} · virtual · self-paced</div>
            <h1 className="display">{program.title}</h1>
            <p className="text-secondary">{program.description}</p>
            <h2 className="h5 mt-4">Skills covered</h2>
            <div className="d-flex flex-wrap gap-2">{(program.skills || []).map((skill) => <span className="chip" key={skill}>{skill}</span>)}</div>
            <h2 className="h5 mt-4">Learning outcomes</h2>
            <ul>{(program.outcomes || []).map((item) => <li key={item}>{item}</li>)}</ul>
            <h2 className="h5">Project</h2>
            <p>{program.project_details}</p>
            <h2 className="h5">Prerequisites</h2>
            <p>{program.prerequisites}</p>
            <h2 className="h5">Three-month plan</h2>
            <div className="d-grid gap-2">
              {(program.months || []).map((month) => (
                <article key={month.month_number} className="panel p-3">
                  <strong>{month.title}</strong>
                  <div className="text-secondary small">{month.summary}</div>
                </article>
              ))}
              {(program.months || []).length === 0 && (program.modules || []).map((week) => (
                <article key={week.week_number} className="panel p-3">
                  <strong>{week.title}</strong>
                  <div className="text-secondary small">{week.description}</div>
                </article>
              ))}
            </div>
          </div>
          <div className="col-lg-4">
            <aside className="panel p-4" style={{ position: 'sticky', top: 88 }}>
              <div className="text-secondary small">Program fee</div>
              <div className="price mb-1">{inr(program.fee)}</div>
              <div className="small text-secondary mb-3">{program.duration_label || `${program.duration_weeks} weeks`} · {program.delivery_mode || 'Virtual / Online'}</div>
              <p className="small text-secondary">Your start and end dates are confirmed on the offer letter after payment is verified. Payment does not issue the completion certificate.</p>
              {(program.batches || []).slice(0, 1).map((batch) => (
                <p className="small mb-2" key={batch.id}>Published cohort: {batch.start_date} to {batch.end_date}.</p>
              ))}
              {message && <div className="alert alert-success py-2">{message}</div>}
              {error && <div className="alert alert-warning py-2">{error}</div>}
              <button className="btn btn-violet w-100" onClick={apply}>Enrol in this internship</button>
              <Link to="/contact" className="btn btn-line w-100 mt-2">Ask a question</Link>
            </aside>
          </div>
        </div>
        <div className="row g-3 mt-4">
          {[
            ['Who can join?', program.prerequisites],
            ['When does it start?', 'Dates are set when your payment is verified and written on the offer letter.'],
            ['When is the certificate issued?', 'After the modules, approved assignments, approved final project and program duration are complete.'],
          ].map(([question, answer]) => (
            <div className="col-md-4" key={question}>
              <article className="panel p-3 h-100">
                <h2 className="h6">{question}</h2>
                <p className="text-secondary small mb-0">{answer}</p>
              </article>
            </div>
          ))}
        </div>
      </div>
    </section>
  );
}
