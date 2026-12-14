import { useEffect, useState } from 'react';
import { useParams } from 'react-router-dom';
import api from '../api';
import BrandMark from '../components/BrandMark';
import Seo from '../components/Seo';

export default function VerifyCertificate() {
  const { token, certificateId } = useParams();
  const [record, setRecord] = useState(null);
  const [status, setStatus] = useState('loading');

  useEffect(() => {
    const path = token ? `/certificates/verify/${token}` : `/certificates/${certificateId}`;
    setRecord(null);
    setStatus('loading');
    api.get(path)
      .then((res) => {
        setRecord(res.data.data);
        setStatus(res.data.data.revoked ? 'revoked' : 'valid');
      })
      .catch((error) => setStatus(error?.response ? 'missing' : 'offline'));
  }, [token, certificateId]);

  return (
    <section className="section">
      <Seo title="Verify certificate" description="Check whether a Tech Inclusive internship certificate is authentic." />
      <div className="container col-lg-7">
        <article className="panel p-4 verify-card">
          <BrandMark />
          <div className="kicker mt-3">Tech Inclusive Internship Hub</div>
          {status === 'loading' && <p className="mt-3 mb-0">Checking this certificate…</p>}
          {status === 'offline' && <p className="mt-3 mb-0">The verification service could not be reached. Try again in a moment.</p>}
          {status === 'missing' && (
            <>
              <h1 className="verify-status verify-bad mt-3">Certificate not found</h1>
              <p className="text-secondary mb-0">This link does not match a certificate in our records.</p>
            </>
          )}
          {status === 'revoked' && record && (
            <>
              <h1 className="verify-status verify-bad mt-3">Revoked</h1>
              <p>This certificate is no longer valid.</p>
              <CertificateFacts record={record} />
            </>
          )}
          {status === 'valid' && record && (
            <>
              <h1 className="verify-status verify-ok mt-3">Verified certificate</h1>
              <CertificateFacts record={record} />
            </>
          )}
        </article>
      </div>
    </section>
  );
}

function CertificateFacts({ record }) {
  return (
    <dl className="verify-facts mb-0">
      <div><dt>Certificate number</dt><dd>{record.certificate_id}</dd></div>
      <div><dt>Student</dt><dd>{record.student_name}</dd></div>
      <div><dt>Program</dt><dd>{record.program_name}</dd></div>
      <div><dt>Duration</dt><dd>{record.internship_duration} · {record.duration}</dd></div>
      <div><dt>Completed</dt><dd>{record.completion_date}</dd></div>
      <div><dt>Issued</dt><dd>{record.issue_date}</dd></div>
      <div><dt>Status</dt><dd>{record.completion_status}</dd></div>
      <div><dt>Authorized signatory</dt><dd>{record.signatory}</dd></div>
    </dl>
  );
}
