import { useState } from 'react';
import api, { errMsg } from '../api';
import Seo from '../components/Seo';

export default function Contact() {
  const [form, setForm] = useState({ name: '', email: '', phone: '', subject: 'Internship enquiry', message: '', consent: false });
  const [notice, setNotice] = useState('');
  const [error, setError] = useState('');

  const set = (key) => (e) => setForm({ ...form, [key]: e.target.type === 'checkbox' ? e.target.checked : e.target.value });

  async function submit(e) {
    e.preventDefault();
    setError('');
    setNotice('');
    try {
      const { data } = await api.post('/contact', form);
      setNotice(data.message);
      setForm({ ...form, message: '', consent: false });
    } catch (err) {
      setError(errMsg(err));
    }
  }

  return (
    <section className="section">
      <Seo title="Contact" description="Contact Tech Inclusive in Vadodara about virtual internships." />
      <div className="container">
        <div className="row g-4">
          <div className="col-lg-5">
            <div className="kicker">Contact</div>
            <h1 className="display">Talk with Tech Inclusive.</h1>
            <p><i className="bi bi-envelope me-2" /> <a href="mailto:info@techinclusive.com">info@techinclusive.com</a></p>
            <p><i className="bi bi-telephone me-2" /> <a href="tel:+919974814949">+91 99748 14949</a></p>
            <p><i className="bi bi-geo-alt me-2" /> 422, 4th Floor, B/H McDonald Complex, Orchid Plaza, Sama–Savli Road, Vadodara, Gujarat 390024</p>
            <p className="text-secondary">Mon–Sat, 10:00 AM – 7:00 PM IST</p>
            <a className="btn btn-navy" href="https://wa.me/919974814949?text=Hello%20Tech%20Inclusive%2C%20I%20have%20an%20internship%20question." target="_blank" rel="noreferrer">
              <i className="bi bi-whatsapp me-2" /> WhatsApp enquiry
            </a>
          </div>
          <div className="col-lg-7">
            <form className="form-card" onSubmit={submit}>
              {notice && <div className="alert alert-success">{notice}</div>}
              {error && <div className="alert alert-warning">{error}</div>}
              <div className="row g-3">
                <div className="col-md-6"><label className="form-label">Name</label><input className="form-control" required value={form.name} onChange={set('name')} /></div>
                <div className="col-md-6"><label className="form-label">Email</label><input type="email" className="form-control" required value={form.email} onChange={set('email')} /></div>
                <div className="col-md-6"><label className="form-label">Phone</label><input className="form-control" required value={form.phone} onChange={set('phone')} /></div>
                <div className="col-md-6"><label className="form-label">Subject</label><input className="form-control" required value={form.subject} onChange={set('subject')} /></div>
                <div className="col-12"><label className="form-label">Message</label><textarea className="form-control" rows="5" required value={form.message} onChange={set('message')} /></div>
                <div className="col-12 form-check ms-2">
                  <input className="form-check-input" type="checkbox" checked={form.consent} onChange={set('consent')} id="consent" required />
                  <label className="form-check-label" htmlFor="consent">I agree that Tech Inclusive may use these details to reply to this enquiry.</label>
                </div>
                <div className="col-12"><button className="btn btn-violet">Send message</button></div>
              </div>
            </form>
          </div>
        </div>
      </div>
    </section>
  );
}
