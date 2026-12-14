import { useEffect, useState } from 'react';
import api, { errMsg, saveFile } from '../../api';
import DashLayout from '../../components/DashLayout';
import Seo from '../../components/Seo';
import { Markdown } from '../../markdown';

const items = [
  { section: 'Operate' },
  { to: '/admin', label: 'Overview', icon: 'bi-grid', end: true },
  { to: '/admin/students', label: 'Students', icon: 'bi-people' },
  { to: '/admin/reports', label: 'Enrollments', icon: 'bi-person-check' },
  { to: '/admin/payments', label: 'Payments', icon: 'bi-credit-card' },
  { section: 'Program' },
  { to: '/admin/programs', label: 'Programs', icon: 'bi-collection' },
  { to: '/admin/lms', label: 'LMS', icon: 'bi-journal-richtext' },
  { to: '/admin/curriculum', label: 'Curriculum', icon: 'bi-calendar3' },
  { to: '/admin/batches', label: 'Batches', icon: 'bi-calendar-week' },
  { to: '/admin/assignments', label: 'Assignments', icon: 'bi-clipboard' },
  { to: '/admin/projects', label: 'Projects', icon: 'bi-kanban' },
  { section: 'Records' },
  { to: '/admin/offer-letters', label: 'Offer letters', icon: 'bi-envelope-paper' },
  { to: '/admin/certificates', label: 'Certificates', icon: 'bi-award' },
  { to: '/admin/reports', label: 'Reports', icon: 'bi-bar-chart' },
  { section: 'Studio' },
  { to: '/admin/mentors', label: 'Mentors', icon: 'bi-person-workspace' },
  { to: '/admin/materials', label: 'Materials', icon: 'bi-folder2-open' },
  { to: '/admin/coupons', label: 'Coupons', icon: 'bi-ticket' },
  { to: '/admin/testimonials', label: 'Testimonials', icon: 'bi-chat-quote' },
  { to: '/admin/enquiries', label: 'Enquiries', icon: 'bi-inbox' },
  { to: '/admin/notifications', label: 'Notifications', icon: 'bi-bell' },
  { to: '/admin/settings', label: 'Settings', icon: 'bi-gear' },
];

function Shell({ title, children }) {
  return <DashLayout title={title} items={items} variant="admin"><Seo title={`Admin · ${title}`} />{children}</DashLayout>;
}

const emptyLesson = {
  title: '', introduction: '', objectivesText: '', body: '', summary: '', published: true,
};

export function AdminLms() {
  const [programs, setPrograms] = useState([]);
  const [programId, setProgramId] = useState('');
  const [tree, setTree] = useState(null);
  const [lesson, setLesson] = useState(emptyLesson);
  const [moduleId, setModuleId] = useState('');
  const [preview, setPreview] = useState(false);
  const [progress, setProgress] = useState([]);
  const [error, setError] = useState('');
  const [message, setMessage] = useState('');

  useEffect(() => {
    api.get('/admin/programs').then((res) => {
      setPrograms(res.data.data || []);
      if (res.data.data?.[0]) setProgramId(String(res.data.data[0].id));
    }).catch((e) => setError(errMsg(e)));
  }, []);

  function load(id) {
    if (!id) return;
    api.get(`/admin/lms/${id}`).then((res) => setTree(res.data.data)).catch((e) => setError(errMsg(e)));
    api.get(`/admin/lms/${id}/progress`).then((res) => setProgress(res.data.data || [])).catch(() => {});
  }

  useEffect(() => { load(programId); }, [programId]);

  async function openLesson(id) {
    const { data } = await api.get(`/admin/lms/lessons/${id}`);
    const row = data.data;
    setModuleId(String(row.module_id));
    setLesson({
      id: row.id,
      title: row.title,
      introduction: row.introduction,
      objectivesText: (row.objectives || []).join('\n'),
      body: row.body,
      summary: row.summary,
      published: row.published,
    });
    setPreview(false);
  }

  function payload() {
    return {
      title: lesson.title,
      introduction: lesson.introduction,
      objectives: lesson.objectivesText.split('\n').map((line) => line.trim()).filter(Boolean),
      body: lesson.body,
      summary: lesson.summary,
      checks: [],
      published: Boolean(lesson.published),
    };
  }

  async function saveLesson(event) {
    event.preventDefault();
    setError('');
    try {
      if (lesson.id) {
        await api.put(`/admin/lms/lessons/${lesson.id}`, payload());
      } else {
        await api.post(`/admin/lms/modules/${moduleId}/lessons`, payload());
      }
      setMessage('Lesson saved.');
      load(programId);
    } catch (e) {
      setError(errMsg(e));
    }
  }

  async function saveRules(event) {
    event.preventDefault();
    const form = new FormData(event.target);
    try {
      await api.put(`/admin/lms/${programId}/rules`, {
        require_lessons: form.get('require_lessons') === 'on',
        require_assessments: form.get('require_assessments') === 'on',
        project_details: form.get('project_details'),
      });
      setMessage('Completion rules saved.');
    } catch (e) {
      setError(errMsg(e));
    }
  }

  function insert(snippet) {
    setLesson({ ...lesson, body: `${lesson.body}\n${snippet}` });
  }

  return (
    <Shell title="LMS">
      {error && <div className="alert alert-warning">{error}</div>}
      {message && <div className="alert alert-success">{message}</div>}
      <div className="panel p-3 mb-3">
        <label className="form-label" htmlFor="program">Program</label>
        <select id="program" className="form-select" value={programId} onChange={(e) => setProgramId(e.target.value)}>
          {programs.map((program) => <option key={program.id} value={program.id}>{program.title}</option>)}
        </select>
      </div>
      {tree && (
        <form className="panel p-3 mb-3" key={programId} onSubmit={saveRules}>
          <h2 className="h6">Completion rules</h2>
          <label className="me-3"><input name="require_lessons" type="checkbox" defaultChecked={tree.program.require_lessons} /> Require every published lesson</label>
          <label><input name="require_assessments" type="checkbox" defaultChecked={tree.program.require_assessments} /> Require a passing monthly assessment</label>
          <textarea className="form-control mt-2" name="project_details" rows="3" defaultValue={tree.program.project_details} />
          <button className="btn btn-navy btn-sm mt-2">Save rules</button>
        </form>
      )}
      <div className="lesson-layout">
        <div>
          {(tree?.modules || []).map((module) => (
            <article key={module.id} className="panel p-3 mb-2">
              <div className="d-flex justify-content-between gap-2">
                <strong>Week {module.week_number}: {module.title}</strong>
                <button className="btn btn-line btn-sm" type="button" onClick={() => { setLesson(emptyLesson); setModuleId(String(module.id)); }}>New lesson</button>
              </div>
              {(module.lessons || []).map((item) => (
                <button key={item.id} className="btn btn-link btn-sm d-block text-start" type="button" onClick={() => openLesson(item.id)}>
                  {item.published ? 'Published' : 'Hidden'} · {item.title}
                </button>
              ))}
            </article>
          ))}
          <h2 className="h6 mt-4">Student progress</h2>
          <div className="table-card">
            <table className="table">
              <thead><tr><th>Student</th><th>Lessons</th><th>Assessments</th><th>Progress</th></tr></thead>
              <tbody>
                {progress.map((row) => (
                  <tr key={row.enrollment_id}>
                    <td>{row.student}<div className="small text-secondary">{row.email}</div></td>
                    <td>{row.lessons_completed}/{row.lessons_total}</td>
                    <td>{row.assessments_passed}/{row.assessments_total}</td>
                    <td>{row.progress}%</td>
                  </tr>
                ))}
              </tbody>
            </table>
            {progress.length === 0 && <div className="empty">No paid enrolments for this program.</div>}
          </div>
        </div>
        <form className="panel p-3" onSubmit={saveLesson}>
          <h2 className="h6">{lesson.id ? 'Edit lesson' : 'New lesson'}</h2>
          {!lesson.id && (
            <select className="form-select mb-2" value={moduleId} onChange={(e) => setModuleId(e.target.value)} required>
              <option value="">Choose a week</option>
              {(tree?.modules || []).map((module) => <option key={module.id} value={module.id}>Week {module.week_number}: {module.title}</option>)}
            </select>
          )}
          <input className="form-control mb-2" placeholder="Title" value={lesson.title} onChange={(e) => setLesson({ ...lesson, title: e.target.value })} required />
          <textarea className="form-control mb-2" rows="2" placeholder="Introduction" value={lesson.introduction} onChange={(e) => setLesson({ ...lesson, introduction: e.target.value })} required />
          <textarea className="form-control mb-2" rows="3" placeholder="One objective per line" value={lesson.objectivesText} onChange={(e) => setLesson({ ...lesson, objectivesText: e.target.value })} required />
          <div className="d-flex gap-2 mb-2 flex-wrap">
            <button className="btn btn-line btn-sm" type="button" onClick={() => insert('## Heading')}>Heading</button>
            <button className="btn btn-line btn-sm" type="button" onClick={() => insert('- Item')}>List</button>
            <button className="btn btn-line btn-sm" type="button" onClick={() => insert('```\ncode\n```')}>Code</button>
            <button className="btn btn-line btn-sm" type="button" onClick={() => insert('[Link](https://example.com)')}>Link</button>
            <button className="btn btn-line btn-sm" type="button" onClick={() => setPreview((value) => !value)}>{preview ? 'Edit' : 'Preview'}</button>
          </div>
          {preview ? <Markdown source={lesson.body} /> : (
            <textarea className="form-control mb-2" rows="14" value={lesson.body} onChange={(e) => setLesson({ ...lesson, body: e.target.value })} required />
          )}
          <textarea className="form-control mb-2" rows="2" placeholder="Summary" value={lesson.summary} onChange={(e) => setLesson({ ...lesson, summary: e.target.value })} required />
          <label className="d-block mb-2"><input type="checkbox" checked={lesson.published} onChange={(e) => setLesson({ ...lesson, published: e.target.checked })} /> Published</label>
          <div className="d-flex gap-2">
            <button className="btn btn-navy btn-sm">Save lesson</button>
            {lesson.id && <button className="btn btn-line btn-sm" type="button" onClick={() => saveFile(`/admin/lms/lessons/${lesson.id}/pdf`, `${lesson.title}.pdf`)}>Preview PDF</button>}
          </div>
        </form>
      </div>
      <AssessmentEditor programId={programId} assessments={tree?.assessments || []} onSaved={() => load(programId)} />
    </Shell>
  );
}

function AssessmentEditor({ programId, assessments, onSaved }) {
  const [questions, setQuestions] = useState([]);
  const [assessmentId, setAssessmentId] = useState('');
  const [error, setError] = useState('');

  useEffect(() => {
    if (!assessmentId) return;
    api.get(`/admin/lms/assessments/${assessmentId}/questions`).then((res) => setQuestions(res.data.data || [])).catch((e) => setError(errMsg(e)));
  }, [assessmentId]);

  async function savePaper(event) {
    event.preventDefault();
    const form = Object.fromEntries(new FormData(event.target).entries());
    try {
      await api.post(`/admin/lms/${programId}/assessments`, {
        month_number: Number(form.month_number),
        title: form.title,
        passing_percent: Number(form.passing_percent),
        published: true,
      });
      onSaved();
    } catch (e) {
      setError(errMsg(e));
    }
  }

  async function addQuestion(event) {
    event.preventDefault();
    const form = Object.fromEntries(new FormData(event.target).entries());
    const options = form.options ? form.options.split('\n').map((line) => line.trim()).filter(Boolean) : [];
    try {
      await api.post(`/admin/lms/assessments/${assessmentId}/questions`, {
        type: form.type,
        prompt: form.prompt,
        options: form.type === 'mcq' ? options : [],
        answer: form.answer,
        explanation: form.explanation,
        marks: Number(form.marks),
      });
      event.target.reset();
      const res = await api.get(`/admin/lms/assessments/${assessmentId}/questions`);
      setQuestions(res.data.data || []);
    } catch (e) {
      setError(errMsg(e));
    }
  }

  return (
    <section className="panel p-3 mt-3">
      <h2 className="h6">Monthly assessments</h2>
      {error && <div className="alert alert-warning">{error}</div>}
      <form className="row g-2 mb-3" onSubmit={savePaper}>
        <div className="col-md-2"><input className="form-control" name="month_number" type="number" min="1" max="12" placeholder="Month" required /></div>
        <div className="col-md-5"><input className="form-control" name="title" placeholder="Title" required /></div>
        <div className="col-md-3"><input className="form-control" name="passing_percent" type="number" min="1" max="100" placeholder="Pass %" required /></div>
        <div className="col-md-2"><button className="btn btn-navy btn-sm">Save paper</button></div>
      </form>
      <select className="form-select mb-2" value={assessmentId} onChange={(e) => setAssessmentId(e.target.value)}>
        <option value="">Choose a paper</option>
        {assessments.map((paper) => <option key={paper.id} value={paper.id}>Month {paper.month_number}: {paper.title} · pass {paper.passing_percent}% · {paper.questions_count} questions</option>)}
      </select>
      {questions.map((question) => <p key={question.id} className="small mb-1">{question.position}. {question.prompt}</p>)}
      {assessmentId && (
        <form className="row g-2 mt-2" onSubmit={addQuestion}>
          <div className="col-md-3">
            <select className="form-select" name="type">
              <option value="mcq">Multiple choice</option>
              <option value="short">Short answer</option>
              <option value="practical">Practical</option>
            </select>
          </div>
          <div className="col-md-7"><input className="form-control" name="prompt" placeholder="Question" required /></div>
          <div className="col-md-2"><input className="form-control" name="marks" type="number" min="1" defaultValue="1" required /></div>
          <div className="col-12"><textarea className="form-control" name="options" rows="2" placeholder="Multiple choice options, one per line" /></div>
          <div className="col-md-6"><input className="form-control" name="answer" placeholder="Answer. For short answers, separate acceptable replies with ||" required /></div>
          <div className="col-md-6"><input className="form-control" name="explanation" placeholder="Feedback shown after the attempt" /></div>
          <div className="col-12"><button className="btn btn-line btn-sm">Add question</button></div>
        </form>
      )}
    </section>
  );
}
