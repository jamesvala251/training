import { useEffect, useState } from 'react';
import { useParams } from 'react-router-dom';
import api, { errMsg } from '../api';
import Seo from '../components/Seo';

export default function VerifyCertificate() {
  const { certificateId } = useParams();
  const [record, setRecord] = useState(null);
  const [error, setError] = useState('');

  useEffect(() => {
    api.get(`/certificates/${certificateId}`)
      .then((res) => setRecord(res.data.data))
      .catch((e) => setError(errMsg(e)));
  }, [certificateId]);

  return (
    <section className="section">
      <Seo title="Verify certificate" description="Check whether a Tech Inclusive internship certificate is authentic." />
      <div className="container col-lg-7">
        <div className="kicker">Certificate check</div>
        <h1 className="display">Verification</h1>
        {error && <div className="alert alert-warning">{error}</div>}
        {record && (
          <article className="panel p-4">
            <div className={record.revoked ? 'badge-soft badge-revoked' : 'badge-soft badge-issued'}>
              {record.revoked ? 'Revoked' : 'Authentic'}
            </div>
            <h2 className="h3 mt-3 mb-1">{record.student_name}</h2>
            <p className="mb-1">{record.program_name}</p>
            <p className="text-secondary mb-0">Certificate ID {record.certificate_id}</p>
            <p className="text-secondary mb-0">Issued {record.issue_date} · {record.duration}</p>
            <p className="text-secondary">Completion status: {record.completion_status}</p>
            {record.revoked && <p>Revoked on {record.revoked_at}. Reason: {record.revoke_reason}</p>}
          </article>
        )}
      </div>
    </section>
  );
}
