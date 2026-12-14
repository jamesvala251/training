import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import api, { errMsg, saveFile, statusClass } from '../../api';
import DashLayout from '../../components/DashLayout';
import Seo from '../../components/Seo';
import { Markdown } from '../../markdown';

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
      <Seo title={title} description="Text-based lessons, notes and assessments for your internship." />
      {children}
    </DashLayout>
  );
}

export function MyLearning() {
  const [rows, setRows] = useState(null);
  const [error, setError] = useState('');
  useEffect(() => {
    api.get('/student/learning').then((res) => setRows(res.data.data)).catch((e) => setError(errMsg(e)));
  }, []);
  return (
    <Shell title="My Learning">
      {error && <div className="alert alert-warning">{error}</div>}
      {rows === null ? <div className="loading-state">Loading your lessons…</div> : rows.map((row) => (
        <article key={row.enrollment_id} className="panel p-4 mb-3">
          <div className="kicker">Enrolled program</div>
          <h2 className="h4 mb-1">{row.program}</h2>
          <p className="text-secondary mb-3">
            {row.start_date || 'Start date pending'} to {row.end_date || 'end date pending'} · {row.duration}
          </p>
          <div className="d-flex justify-content-between small mb-1"><span>Overall progress</span><strong>{row.progress}%</strong></div>
          <div className="progress-thin mb-4"><span style={{ width: `${row.progress || 0}%` }} /></div>
          <div className="row g-3 mb-3">
            {[
              ['Lessons completed', `${row.lessons_completed} / ${row.lessons_total}`],
              ['Modules pending', row.modules_pending],
              ['Assignments approved', `${row.assignments_completed} / ${row.assignments_total}`],
              ['Assessments passed', `${row.assessments_passed} / ${row.assessments_total}`],
              ['Final project', row.project_status],
            ].map(([label, value]) => (
              <div className="col-6 col-md-4" key={label}>
                <div className="small text-secondary">{label}</div>
                <strong>{value}</strong>
              </div>
            ))}
          </div>
          <Link className="btn btn-navy" to={`/student/learn/${row.enrollment_id}`}>Open curriculum</Link>
        </article>
      ))}
      {rows?.length === 0 && <div className="empty">Lessons open after your internship payment is verified.</div>}
    </Shell>
  );
}

export function Curriculum() {
  const { enrollmentId } = useParams();
  const [data, setData] = useState(null);
  const [error, setError] = useState('');
  useEffect(() => {
    api.get(`/student/learning/${enrollmentId}`).then((res) => setData(res.data.data)).catch((e) => setError(errMsg(e)));
  }, [enrollmentId]);
  const summary = data?.summary;
  return (
    <Shell title="Curriculum">
      {error && <div className="alert alert-warning">{error}</div>}
      {!data ? <div className="loading-state">Loading the curriculum…</div> : (
        <>
          <div className="admin-lead">
            <h2>{data.program}</h2>
            <p>{data.start_date} to {data.end_date} · {data.duration} · {summary?.lessons_completed || 0} of {summary?.lessons_total || 0} lessons completed</p>
          </div>
          <div className="progress-thin mb-4"><span style={{ width: `${summary?.progress || 0}%` }} /></div>
          {(data.months || []).map((month) => (
            <section key={month.month_number} className="mb-4">
              <h2 className="h5">Month {month.month_number}: {month.title}</h2>
              <p className="text-secondary small">{month.summary}</p>
              {(month.weeks || []).map((week) => (
                <article key={week.id} className="panel p-3 mb-2">
                  <div className="d-flex justify-content-between gap-3 flex-wrap">
                    <strong>Week {week.week_number}: {week.title}</strong>
                    <button className="btn btn-line btn-sm" onClick={() => saveFile(`/student/modules/${week.id}/notes`, `week-${week.week_number}.pdf`)}>Module notes</button>
                  </div>
                  <p className="small text-secondary mb-2">{week.description}</p>
                  <div className="d-grid gap-2">
                    {(week.lessons || []).map((lesson) => (
                      <Link key={lesson.id} to={`/student/lessons/${lesson.id}`} className="list-row">
                        <span>{lesson.completed ? 'Completed' : 'Pending'} · {lesson.reading_minutes} min</span>
                        <span>{lesson.title}</span>
                      </Link>
                    ))}
                  </div>
                </article>
              ))}
            </section>
          ))}
        </>
      )}
    </Shell>
  );
}

export function LessonReader() {
  const { lessonId } = useParams();
  const [lesson, setLesson] = useState(null);
  const [error, setError] = useState('');
  const [message, setMessage] = useState('');
  const [openCheck, setOpenCheck] = useState(false);

  useEffect(() => {
    setLesson(null);
    setOpenCheck(false);
    api.get(`/student/lessons/${lessonId}`).then((res) => setLesson(res.data.data)).catch((e) => setError(errMsg(e)));
  }, [lessonId]);

  useEffect(() => {
    if (!lesson) return undefined;
    const article = document.querySelector('.lesson-article');
    if (!article) return undefined;
    let timer;
    function onScroll() {
      const total = article.scrollHeight - article.clientHeight;
      const percent = total <= 0 ? 100 : Math.min(100, Math.round((article.scrollTop / total) * 100));
      clearTimeout(timer);
      timer = setTimeout(() => {
        api.post(`/student/lessons/${lesson.id}/progress`, { percent }).catch(() => {});
      }, 700);
    }
    article.addEventListener('scroll', onScroll);
    return () => {
      article.removeEventListener('scroll', onScroll);
      clearTimeout(timer);
    };
  }, [lesson]);

  async function complete() {
    try {
      const { data } = await api.post(`/student/lessons/${lesson.id}/complete`);
      setMessage(data.message);
      setLesson({ ...lesson, completed: true, progress_percent: 100 });
    } catch (e) {
      setError(errMsg(e));
    }
  }

  return (
    <Shell title={lesson?.title || 'Lesson'}>
      {error && <div className="alert alert-warning">{error}</div>}
      {!lesson ? <div className="loading-state">Opening the lesson…</div> : (
        <div className="lesson-layout">
          <article className="lesson-article panel">
            <div className="read-progress"><span style={{ width: `${lesson.completed ? 100 : lesson.progress_percent}%` }} /></div>
            <p className="small text-secondary mb-1">{lesson.program} · Week {lesson.week_number} · {lesson.module} · {lesson.reading_minutes} min</p>
            <h2>{lesson.title}</h2>
            <p>{lesson.introduction}</p>
            <h3>Learning objectives</h3>
            <ul>{(lesson.objectives || []).map((item) => <li key={item}>{item}</li>)}</ul>
            <Markdown source={lesson.body} />
            <h3>Summary</h3>
            <p>{lesson.summary}</p>
            {(lesson.checks || []).length > 0 && (
              <div className="check-box">
                <h3>Check your understanding</h3>
                {lesson.checks.map((check) => (
                  <div key={check.question} className="mb-2">
                    <p className="mb-1">{check.question}</p>
                    {openCheck && <p className="small mb-0"><strong>Answer. </strong>{check.answer}</p>}
                  </div>
                ))}
                <button className="btn btn-line btn-sm" type="button" onClick={() => setOpenCheck((open) => !open)}>{openCheck ? 'Hide answers' : 'Show answers'}</button>
              </div>
            )}
          </article>
          <aside className="lesson-tools">
            <div className="panel p-3">
              <div className="small text-secondary mb-2">{lesson.completed ? 'Completed' : 'In progress'}</div>
              {message && <div className="small mb-2">{message}</div>}
              <div className="d-grid gap-2">
                {!lesson.completed && <button className="btn btn-navy btn-sm" onClick={complete}>Mark lesson complete</button>}
                <button className="btn btn-line btn-sm" onClick={() => saveFile(`/student/lessons/${lesson.id}/pdf`, `${lesson.title}.pdf`)}>Download PDF</button>
                <button className="btn btn-line btn-sm" onClick={() => saveFile(`/student/modules/${lesson.module_id}/notes`, `${lesson.module}.pdf`)}>Download module notes</button>
                {lesson.previous_id && <Link className="btn btn-line btn-sm" to={`/student/lessons/${lesson.previous_id}`}>Previous lesson</Link>}
                {lesson.next_id && <Link className="btn btn-navy btn-sm" to={`/student/lessons/${lesson.next_id}`}>Next lesson</Link>}
              </div>
            </div>
          </aside>
        </div>
      )}
    </Shell>
  );
}

export function Assessments() {
  const [rows, setRows] = useState(null);
  const [error, setError] = useState('');
  useEffect(() => {
    api.get('/student/assessments').then((res) => setRows(res.data.data)).catch((e) => setError(errMsg(e)));
  }, []);
  return (
    <Shell title="Monthly assessments">
      {error && <div className="alert alert-warning">{error}</div>}
      {(rows || []).map((row) => (
        <article key={row.id} className="panel p-3 mb-2 d-flex justify-content-between gap-3 flex-wrap">
          <div>
            <strong>{row.title}</strong>
            <div className="small text-secondary">{row.program} · Month {row.month_number} · Pass mark {row.passing_percent}% · Attempts {row.attempts}</div>
          </div>
          <div className="d-flex align-items-center gap-2">
            <span className={statusClass(row.passed ? 'approved' : 'pending')}>{row.passed ? 'Passed' : 'Not passed'}</span>
            <Link className="btn btn-navy btn-sm" to={`/student/assessments/${row.id}`}>Open</Link>
          </div>
        </article>
      ))}
      {rows?.length === 0 && <div className="empty">Assessments appear with your program’s study material.</div>}
    </Shell>
  );
}

export function AssessmentTake() {
  const { assessmentId } = useParams();
  const [paper, setPaper] = useState(null);
  const [error, setError] = useState('');
  const [result, setResult] = useState(null);

  function load() {
    api.get(`/student/assessments/${assessmentId}`).then((res) => setPaper(res.data.data)).catch((e) => setError(errMsg(e)));
  }
  useEffect(() => { load(); }, [assessmentId]);

  async function submit(event) {
    event.preventDefault();
    const form = new FormData(event.target);
    const answers = (paper.questions || []).map((question) => ({
      question_id: question.id,
      value: String(form.get(`q-${question.id}`) || ''),
    }));
    try {
      const { data } = await api.post(`/student/assessments/${assessmentId}/attempts`, { answers });
      setResult(data);
      load();
    } catch (e) {
      setError(errMsg(e));
    }
  }

  return (
    <Shell title={paper?.title || 'Assessment'}>
      {error && <div className="alert alert-warning">{error}</div>}
      {!paper ? <div className="loading-state">Loading questions…</div> : (
        <form className="panel p-4" onSubmit={submit}>
          <p className="text-secondary">Passing mark {paper.passing_percent}%. You can try again. Earlier attempts stay on your record.</p>
          {(paper.questions || []).map((question, index) => (
            <fieldset key={question.id} className="mb-4">
              <legend className="h6">{index + 1}. {question.prompt}</legend>
              <div className="small text-secondary mb-2">{question.type} · {question.marks} marks</div>
              {question.type === 'mcq' ? (question.options || []).map((option) => (
                <label key={option} className="d-block mb-1">
                  <input className="me-2" type="radio" name={`q-${question.id}`} value={option} required />{option}
                </label>
              )) : (
                <textarea className="form-control" name={`q-${question.id}`} rows={question.type === 'practical' ? 4 : 2} required />
              )}
            </fieldset>
          ))}
          <button className="btn btn-navy">Submit attempt</button>
          {result && (
            <div className="mt-4">
              <strong>{result.message}</strong>
              <div className="small mb-2">{result.data.score} / {result.data.max_score} · {result.data.percent}%</div>
              {(result.data.review || []).map((item) => (
                <p key={item.question_id} className="small mb-2">{item.correct ? 'Correct' : 'Review'} · {item.explanation}</p>
              ))}
            </div>
          )}
        </form>
      )}
    </Shell>
  );
}
