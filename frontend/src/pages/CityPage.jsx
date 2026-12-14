import { Link, useParams } from 'react-router-dom';
import cities from '../data/cities';
import Seo from '../components/Seo';

export default function CityPage() {
  const { city } = useParams();
  const page = cities[city];
  if (!page) {
    return (
      <section className="section container">
        <h1 className="display">This city page is not available.</h1>
        <Link to="/programs">Browse programs</Link>
      </section>
    );
  }

  return (
    <section className="section">
      <Seo title={page.title} description={page.intro} />
      <div className="container col-lg-9">
        <div className="kicker">Internship · {page.name}</div>
        <h1 className="display">{page.title}</h1>
        <p className="fs-5 text-secondary">{page.intro}</p>
        <div className="d-grid gap-3 my-4">
          {page.points.map((point) => (
            <article key={point} className="panel p-4">{point}</article>
          ))}
        </div>
        <div className="d-flex gap-2 flex-wrap">
          <Link to="/programs" className="btn btn-violet">Explore Internship Programs</Link>
          <Link to="/contact" className="btn btn-line">Contact</Link>
        </div>
      </div>
    </section>
  );
}
