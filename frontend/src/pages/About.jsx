import Seo from '../components/Seo';

export default function About() {
  return (
    <section className="section">
      <Seo title="About Tech Inclusive" description="Tech Inclusive is a Vadodara technology studio. The Internship Hub is its virtual training program for students." />
      <div className="container col-lg-9">
        <div className="kicker">About us</div>
        <h1 className="display">A Vadodara studio that also teaches the work.</h1>
        <p className="text-secondary fs-5">Tech Inclusive designs, builds and supports digital products for startups, SMEs and enterprises. The Internship Hub is the training side of that practice: short, virtual, and judged on a project.</p>
        <div className="row g-3 my-4">
          {[
            ['IT services', 'Software and SaaS, web applications, Flutter and React Native mobile apps, AI systems, cloud and automation.'],
            ['Where we work', 'The office is at 422, 4th Floor, Orchid Plaza, Sama–Savli Road, Vadodara 390024. Internships themselves are virtual.'],
            ['Who the internship is for', 'BE, BTech, BCA, MCA, BSc IT, diploma and similar students who want a four-week build, not a pile of videos.'],
            ['What success means', 'You finish the weekly modules, pass the assignments, and get the final project evaluated. That is the path to a certificate.'],
          ].map(([title, copy]) => (
            <div className="col-md-6" key={title}>
              <article className="panel p-4 h-100">
                <h2 className="h5">{title}</h2>
                <p className="text-secondary mb-0">{copy}</p>
              </article>
            </div>
          ))}
        </div>
        <h2 className="h4">Internship objectives</h2>
        <ul>
          <li>Give students a scoped project they can put on GitHub and LinkedIn.</li>
          <li>Teach the tools the studio actually uses: React, Laravel, Python, Flutter, analytics and security basics.</li>
          <li>Keep assessment with a named mentor, with feedback stored on the submission.</li>
          <li>Issue a verifiable certificate only after that assessment, with a public QR check.</li>
        </ul>
      </div>
    </section>
  );
}
