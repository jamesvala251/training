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

  async function apply(batchId) {
    if (!user) {
      navigate('/register', { state: { program: slug } });
      return;
    }
    if (user.role !== 'student') {
      setError('Apply from a student account.');
      return;
    }
    try {
      const { data } = await api.post('/student/enrollments', { program_id: program.id, batch_id: batchId });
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
            <div className="kicker">{program.duration_weeks} weeks · virtual</div>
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
            <h2 className="h5">Weekly plan</h2>
            <div className="d-grid gap-2">
              {(program.modules || []).map((week) => (
                <article key={week.week_number} className="panel p-3">
                  <strong>Week {week.week_number}: {week.title}</strong>
                  <div className="text-secondary small">{week.description}</div>
                </article>
              ))}
            </div>
          </div>
          <div className="col-lg-4">
            <aside className="panel p-4">
              <div className="text-secondary small">Program fee</div>
              <div className="price mb-2">{inr(program.fee)}</div>
              <p className="small text-secondary">Enrolment stays pending until Razorpay payment is verified on the server.</p>
              {message && <div className="alert alert-success py-2">{message}</div>}
              {error && <div className="alert alert-warning py-2">{error}</div>}
              <h2 className="h6">Open batches</h2>
              {(program.batches || []).length === 0 && <p className="small text-secondary">No batch is open right now. Register and we will notify you when one is.</p>}
              {(program.batches || []).map((batch) => (
                <div key={batch.id} className="border rounded-3 p-3 mb-2">
                  <strong>{batch.name}</strong>
                  <div className="small text-secondary">
                    {batch.start_date} to {batch.end_date}<br />
                    Apply by {batch.enrollment_deadline}<br />
                    {batch.seats_left} seats left · Mentor: {batch.mentor}
                  </div>
                  <button className="btn btn-violet btn-sm mt-2" onClick={() => apply(batch.id)}>Apply now</button>
                </div>
              ))}
              <Link to="/contact" className="btn btn-line w-100 mt-2">Ask a question</Link>
            </aside>
          </div>
        </div>
      </div>
    </section>
  );
}
