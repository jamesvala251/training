import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import api, { inr } from '../api';
import Seo from '../components/Seo';

const steps = [
  ['Choose a program', 'Select a three-month virtual internship in the technology you want to practise.'],
  ['Register and pay', 'Add your college details. The internship starts only after Razorpay payment is verified.'],
  ['Learn and build', 'Work through monthly modules, assignments and a practical final project.'],
  ['Get certified', 'An admin reviews the completed work. The certificate is not issued at payment.'],
];

const months = [
  ['01', 'Fundamentals', 'Core concepts, learning materials and the first practical exercises.'],
  ['02', 'Practical learning', 'Hands-on work, technical assignments and a smaller build.'],
  ['03', 'Final project', 'A real project, documentation and the submission used for completion.'],
];

const reasons = [
  ['Structured, not open-ended', 'Every program has a published fee, duration, curriculum and completion rules.'],
  ['Work you can show', 'Assignments and the final project are submitted in the hub, with GitHub where the work is code.'],
  ['A certificate with a record', 'Completion certificates carry a unique ID and a public QR check. Payment alone does not create one.'],
  ['Built in Vadodara', 'Tech Inclusive is a product studio. The internship follows that delivery style, virtually.'],
];

export default function Home() {
  const [home, setHome] = useState(null);
  const [error, setError] = useState('');

  useEffect(() => {
    api.get('/home').then((res) => setHome(res.data)).catch(() => setError('Live figures will appear when the API is running.'));
  }, []);

  const stats = home?.stats;
  const programs = home?.programs || [];
  const faqs = home?.faqs || [];

  return (
    <div className="home">
      <Seo title="Build your future in technology" description="Three-month virtual internship programs from Tech Inclusive for aspiring technology professionals." />
      <section className="hero">
        <div className="container">
          <div className="hero-grid">
            <div>
              <div className="kicker">Tech Inclusive Internship Hub</div>
              <h1 className="display">Build your future in technology.</h1>
              <p className="lede">A three-month virtual internship. Written lessons, practical work, and a certificate only after the program is complete.</p>
              <div className="d-flex gap-2 flex-wrap mt-4">
                <Link to="/programs" className="btn btn-violet">Explore internship programs</Link>
                <a href="#how" className="btn btn-line">How it works</a>
              </div>
            </div>
            <div className="stage" aria-hidden="true">
              <article className="stage-sheet">
                <img src="/logo-mark.svg" alt="" />
                <div className="stage-kicker">Certificate of internship completion</div>
                <strong>Issued when the work is finished</strong>
                <p>Three months of study, an approved project, and a public QR check. Payment alone does not print it.</p>
              </article>
            </div>
          </div>
          <div className="stat-strip">
            <div><strong>{stats ? stats.students : '—'}</strong><span>Registered students</span></div>
            <div><strong>{stats ? stats.active_enrollments : '—'}</strong><span>Active enrolments</span></div>
            <div><strong>{stats ? stats.programs : '—'}</strong><span>Open programs</span></div>
            <div><strong>{stats ? stats.certificates : '—'}</strong><span>Certificates issued</span></div>
          </div>
          {error && <p className="text-secondary small mt-2 mb-0">{error}</p>}
        </div>
      </section>

      <section className="section section-paper" id="programs">
        <div className="container">
          <div className="d-flex justify-content-between align-items-end mb-4 flex-wrap gap-3">
            <div>
              <div className="kicker">Programs</div>
              <h2 className="display">Choose a three-month program</h2>
              <p className="home-intro">Each program has a published fee, a written curriculum, and a project you submit in the hub.</p>
            </div>
            <Link to="/programs" className="btn btn-line">View all programs</Link>
          </div>
          <div className="row g-3">
            {programs.slice(0, 6).map((program) => (
              <div className="col-md-6 col-lg-4" key={program.id}>
                <Link to={`/programs/${program.slug}`} className="program-card home-program">
                  <div className="d-flex justify-content-between mb-3">
                    <span className="icon-blob"><i className={`bi ${program.icon || 'bi-code-slash'}`} /></span>
                    <span className="chip">{program.duration_label || `${program.duration_weeks} weeks`}</span>
                  </div>
                  <h3 className="h5">{program.title}</h3>
                  <p className="text-secondary small flex-grow-1">{program.summary}</p>
                  <div className="d-flex justify-content-between align-items-center mt-2">
                    <span className="price">{inr(program.fee)}</span>
                    <span className="text-primary fw-semibold">Explore</span>
                  </div>
                </Link>
              </div>
            ))}
          </div>
        </div>
      </section>

      <section className="section" id="how">
        <div className="container">
          <div className="kicker">How it works</div>
          <h2 className="display mb-2">How the internship works</h2>
          <p className="home-intro">Enrolment starts after payment. The certificate waits until the work and the three months are complete.</p>
          <div className="step-grid">
            {steps.map(([title, copy], index) => (
              <article className="step" key={title}>
                <span className="step-no">{String(index + 1).padStart(2, '0')}</span>
                <h3 className="h5 mb-1">{title}</h3>
                <p className="text-secondary mb-0">{copy}</p>
              </article>
            ))}
          </div>
        </div>
      </section>

      <section className="section section-paper">
        <div className="container">
          <div className="kicker">Curriculum</div>
          <h2 className="display mb-2">Three months, in order</h2>
          <p className="home-intro">The same shape in every program: foundations, practical work, then the project that closes the internship.</p>
          <div className="journey">
            {months.map(([no, title, copy]) => (
              <article className="journey-card" key={no}>
                <strong>Month {no}</strong>
                <h3 className="h5 mb-1">{title}</h3>
                <p className="text-secondary mb-0">{copy}</p>
              </article>
            ))}
          </div>
        </div>
      </section>

      <section className="section why-section">
        <div className="container why-grid">
          <div>
            <div className="kicker">Why Tech Inclusive</div>
            <h2 className="display">A studio standard for virtual training</h2>
            <p className="text-secondary">The company builds software, web, mobile and AI products in Vadodara. Internships use the same expectation: a scoped brief and a finished piece of work.</p>
          </div>
          <div className="why-list">
            {reasons.map(([title, copy]) => (
              <article key={title}>
                <h3 className="h6 mb-1">{title}</h3>
                <p className="text-secondary small mb-0">{copy}</p>
              </article>
            ))}
          </div>
        </div>
      </section>

      <section className="section" id="faq">
        <div className="container col-lg-8">
          <div className="kicker">FAQs</div>
          <h2 className="display mb-2">Questions</h2>
          <p className="home-intro">Fees, duration, and when a certificate is actually issued.</p>
          <div className="accordion" id="faq">
            {faqs.map((faq, index) => (
              <div className="accordion-item faq-item mb-2" key={faq.id}>
                <h3 className="accordion-header">
                  <button className={`accordion-button ${index ? 'collapsed' : ''}`} type="button" data-bs-toggle="collapse" data-bs-target={`#faq-${faq.id}`}>
                    {faq.question}
                  </button>
                </h3>
                <div id={`faq-${faq.id}`} className={`accordion-collapse collapse ${index ? '' : 'show'}`} data-bs-parent="#faq">
                  <div className="accordion-body text-secondary">{faq.answer}</div>
                </div>
              </div>
            ))}
            {faqs.length === 0 && <div className="empty">Questions will appear when the catalogue is available.</div>}
          </div>
        </div>
      </section>

      <section className="section pt-0">
        <div className="container">
          <div className="cta-band">
            <div>
              <h2 className="display">Start a three-month virtual internship</h2>
              <p>Choose a program, register with your college details, and pay the published fee.</p>
            </div>
            <Link to="/programs" className="btn btn-violet">Explore Internship Programs</Link>
          </div>
        </div>
      </section>
    </div>
  );
}
