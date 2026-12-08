import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import api, { inr } from '../api';
import Seo from '../components/Seo';

const steps = [
  ['Choose a program', 'Pick a four-week track that matches your branch, from web and Laravel to AI, data or Flutter.'],
  ['Register and pay', 'Create your student account, confirm the fee, and pay through Razorpay. Enrolment opens only after the server verifies the payment.'],
  ['Learn and submit', 'Work through weekly modules, upload assignments, and push your final project to GitHub.'],
  ['Get evaluated', 'Your mentor reviews the work. A certificate is issued only after completion, not after payment.'],
];

const reasons = [
  ['Studio, not a content dump', 'Tech Inclusive builds software, AI, web and mobile products in Vadodara. Internship tasks follow that delivery style.'],
  ['A finish line you can prove', 'Every track ends with a practical project, a GitHub repository and mentor feedback.'],
  ['Clear rules for the certificate', 'Modules, assignments and the project must be completed and evaluated. Paying the fee does not print a certificate.'],
  ['Built for college calendars', 'Four weeks, virtual, with batches, deadlines and a dashboard so you can see what is still open.'],
];

export default function Home() {
  const [home, setHome] = useState(null);
  const [error, setError] = useState('');

  useEffect(() => {
    api.get('/home').then((res) => setHome(res.data)).catch(() => setError('Live figures will appear when the API is running.'));
  }, []);

  const stats = home?.stats;
  const programs = home?.programs || [];
  const testimonials = home?.testimonials || [];
  const faqs = home?.faqs || [];

  return (
    <>
      <Seo
        title="Launch your IT career"
        description="Industry-oriented virtual internships from Tech Inclusive in Vadodara. Learn, build a project, and get certified after evaluation."
      />
      <section className="hero">
        <div className="container">
          <div className="row align-items-center g-5">
            <div className="col-lg-7">
              <div className="kicker"><i className="bi bi-mortarboard" /> Learn. Build. Get Certified.</div>
              <h1 className="display">Launch your IT career with industry-oriented virtual internships.</h1>
              <p className="lede">Four-week programs from a Vadodara product studio. You study the module, submit the work, and earn a certificate only when a mentor signs off.</p>
              <div className="d-flex gap-2 flex-wrap mt-4">
                <Link to="/programs" className="btn btn-violet">Explore programs</Link>
                <Link to="/register" className="btn btn-line">Apply now</Link>
              </div>
            </div>
            <div className="col-lg-5">
              <div className="mock">
                <div className="small mb-2" style={{ opacity: 0.7 }}>Student dashboard · preview</div>
                <div className="mock-row">
                  <div className="d-flex justify-content-between"><span>Web Development</span><span>Week 2</span></div>
                  <div className="bar mt-2"><span /></div>
                </div>
                <div className="mock-row d-flex justify-content-between"><span>Assignment</span><span>Submitted</span></div>
                <div className="mock-row d-flex justify-content-between"><span>Project</span><span>GitHub linked</span></div>
                <div className="mock-row d-flex justify-content-between"><span>Certificate</span><span>After evaluation</span></div>
              </div>
            </div>
          </div>
          <div className="stat-strip mt-5">
            <div><strong>{stats ? stats.students : '—'}</strong><span>Registered students</span></div>
            <div><strong>{stats ? stats.active_enrollments : '—'}</strong><span>Active enrolments</span></div>
            <div><strong>{stats ? stats.programs : '—'}</strong><span>Open programs</span></div>
            <div><strong>{stats ? stats.certificates : '—'}</strong><span>Certificates issued</span></div>
          </div>
          {error && <p className="text-secondary small mt-2 mb-0">{error}</p>}
        </div>
      </section>

      <section className="section" id="programs">
        <div className="container">
          <div className="d-flex justify-content-between align-items-end mb-4 flex-wrap gap-3">
            <div>
              <div className="kicker">Programs</div>
              <h2 className="display">Ten tracks. One standard.</h2>
            </div>
            <Link to="/programs" className="btn btn-line">View all programs</Link>
          </div>
          <div className="row g-3">
            {programs.slice(0, 6).map((program) => (
              <div className="col-md-6 col-lg-4" key={program.id}>
                <Link to={`/programs/${program.slug}`} className="program-card d-block">
                  <div className="d-flex justify-content-between mb-3">
                    <span className="icon-blob"><i className={`bi ${program.icon || 'bi-code-slash'}`} /></span>
                    <span className="chip">{program.duration_weeks} weeks</span>
                  </div>
                  <h3 className="h5">{program.title}</h3>
                  <p className="text-secondary small">{program.summary}</p>
                  <div className="d-flex justify-content-between align-items-center">
                    <span className="price">{inr(program.fee)}</span>
                    <span className="text-primary fw-semibold">Details</span>
                  </div>
                </Link>
              </div>
            ))}
          </div>
        </div>
      </section>

      <section className="section section-paper" id="how">
        <div className="container">
          <div className="kicker">How it works</div>
          <h2 className="display mb-4">From application to certificate</h2>
          <div className="row g-4">
            {steps.map(([title, copy], index) => (
              <div className="col-md-6" key={title}>
                <div className="step">
                  <span className="step-no">{index + 1}</span>
                  <div>
                    <h3 className="h5 mb-1">{title}</h3>
                    <p className="text-secondary mb-0">{copy}</p>
                  </div>
                </div>
              </div>
            ))}
          </div>
        </div>
      </section>

      <section className="section">
        <div className="container why-grid">
          <div>
            <div className="kicker">Why Tech Inclusive</div>
            <h2 className="display">Practice that looks like client work.</h2>
            <p className="text-secondary">The company designs and ships digital products for startups and SMEs. The internship uses that same loop: a brief, a build, a review.</p>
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

      <section className="section section-paper">
        <div className="container">
          <div className="kicker">Student stories</div>
          <h2 className="display mb-4">From completed cohorts</h2>
          {testimonials.length === 0 ? (
            <div className="panel p-4">
              <p className="mb-0 text-secondary">Stories are published here only after a student finishes a cohort and agrees to be quoted. Nothing is shown until that record exists.</p>
            </div>
          ) : (
            <div className="row g-3">
              {testimonials.map((item) => (
                <div className="col-md-4" key={item.id}>
                  <article className="story p-4 h-100">
                    <p>“{item.content}”</p>
                    <strong>{item.name}</strong>
                    <div className="small text-secondary">{item.role}{item.program ? ` · ${item.program}` : ''}</div>
                  </article>
                </div>
              ))}
            </div>
          )}
        </div>
      </section>

      <section className="section" id="pricing">
        <div className="container">
          <div className="row g-4 align-items-center">
            <div className="col-lg-5">
              <div className="kicker">Pricing</div>
              <h2 className="display">One fee per program.</h2>
              <p className="text-secondary">The default fee is ₹2,999 for four weeks. Admins can change a program’s fee, duration and coupons. You always pay the price stored for that program.</p>
            </div>
            <div className="col-lg-7">
              <div className="row g-3">
                {programs.slice(0, 4).map((program) => (
                  <div className="col-sm-6" key={program.id}>
                    <div className="price-card p-3 h-100">
                      <div className="text-secondary small">{program.duration_weeks} weeks</div>
                      <h3 className="h6">{program.title}</h3>
                      <div className="price">{inr(program.fee)}</div>
                    </div>
                  </div>
                ))}
              </div>
            </div>
          </div>
        </div>
      </section>

      <section className="section section-paper" id="faq">
        <div className="container col-lg-8">
          <div className="kicker">FAQs</div>
          <h2 className="display mb-4">Before you apply</h2>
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
          </div>
        </div>
      </section>
    </>
  );
}
