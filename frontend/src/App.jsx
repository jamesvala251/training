import { Navigate, Route, Routes } from 'react-router-dom';
import PublicLayout from './components/PublicLayout';
import Protected from './components/Protected';
import Home from './pages/Home';
import Programs from './pages/Programs';
import ProgramDetail from './pages/ProgramDetail';
import About from './pages/About';
import Contact from './pages/Contact';
import CityPage from './pages/CityPage';
import VerifyCertificate from './pages/VerifyCertificate';
import { ForgotPassword, Login, Register, ResetPassword, VerifyEmail, ChangePassword } from './pages/AuthPages';
import {
  Assignments, Certificates, Feedback, InternshipDetail, Internships, Materials, MonthlyModules, OfferLetter, Pay, Payments,
  Profile, Projects, StudentDashboard, Support,
} from './pages/student/StudentPages';
import { AssessmentTake, Assessments, Curriculum, LessonReader, MyLearning } from './pages/student/LearningPages';
import {
  MentorBatches, MentorDashboard, MentorProjects, MentorRoster, MentorSubmissions,
} from './pages/mentor/MentorPages';
import {
  AdminAssignments, AdminBatches, AdminCertificates, AdminCoupons, AdminCurriculum, AdminDashboard, AdminEnquiries,
  AdminMaterials, AdminMentors, AdminNotifications, AdminOfferLetters, AdminPayments, AdminPrograms, AdminProjects,
  AdminReports, AdminSettings, AdminStudents, AdminTestimonials,
} from './pages/admin/AdminPages';
import { AdminLms } from './pages/admin/AdminLms';

export default function App() {
  return (
    <Routes>
      <Route element={<PublicLayout />}>
        <Route index element={<Home />} />
        <Route path="programs" element={<Programs />} />
        <Route path="programs/:slug" element={<ProgramDetail />} />
        <Route path="about" element={<About />} />
        <Route path="contact" element={<Contact />} />
        <Route path="internship/:city" element={<CityPage />} />
        <Route path="verify/:token" element={<VerifyCertificate />} />
        <Route path="verify-certificate/:certificateId" element={<VerifyCertificate />} />
      </Route>
      <Route path="login" element={<Login />} />
      <Route path="register" element={<Register />} />
      <Route path="forgot-password" element={<ForgotPassword />} />
      <Route path="reset-password/:token" element={<ResetPassword />} />
      <Route path="email/verify/:id/:hash" element={<VerifyEmail />} />
      <Route path="change-password" element={<ChangePassword />} />

      <Route path="student" element={<Protected role="student"><StudentDashboard /></Protected>} />
      <Route path="student/internships" element={<Protected role="student"><Internships /></Protected>} />
      <Route path="student/offer-letter" element={<Protected role="student"><OfferLetter /></Protected>} />
      <Route path="student/modules" element={<Protected role="student"><MonthlyModules /></Protected>} />
      <Route path="student/internships/:id" element={<Protected role="student"><InternshipDetail /></Protected>} />
      <Route path="student/learn" element={<Protected role="student"><MyLearning /></Protected>} />
      <Route path="student/learn/:enrollmentId" element={<Protected role="student"><Curriculum /></Protected>} />
      <Route path="student/lessons/:lessonId" element={<Protected role="student"><LessonReader /></Protected>} />
      <Route path="student/assessments" element={<Protected role="student"><Assessments /></Protected>} />
      <Route path="student/assessments/:assessmentId" element={<Protected role="student"><AssessmentTake /></Protected>} />
      <Route path="student/materials" element={<Protected role="student"><Materials /></Protected>} />
      <Route path="student/assignments" element={<Protected role="student"><Assignments /></Protected>} />
      <Route path="student/projects" element={<Protected role="student"><Projects /></Protected>} />
      <Route path="student/feedback" element={<Protected role="student"><Feedback /></Protected>} />
      <Route path="student/certificates" element={<Protected role="student"><Certificates /></Protected>} />
      <Route path="student/payments" element={<Protected role="student"><Payments /></Protected>} />
      <Route path="student/pay/:id" element={<Protected role="student"><Pay /></Protected>} />
      <Route path="student/profile" element={<Protected role="student"><Profile /></Protected>} />
      <Route path="student/support" element={<Protected role="student"><Support /></Protected>} />

      <Route path="mentor" element={<Protected role="mentor"><MentorDashboard /></Protected>} />
      <Route path="mentor/batches" element={<Protected role="mentor"><MentorBatches /></Protected>} />
      <Route path="mentor/batches/:id" element={<Protected role="mentor"><MentorRoster /></Protected>} />
      <Route path="mentor/submissions" element={<Protected role="mentor"><MentorSubmissions /></Protected>} />
      <Route path="mentor/projects" element={<Protected role="mentor"><MentorProjects /></Protected>} />

      <Route path="admin" element={<Protected role="admin"><AdminDashboard /></Protected>} />
      <Route path="admin/students" element={<Protected role="admin"><AdminStudents /></Protected>} />
      <Route path="admin/programs" element={<Protected role="admin"><AdminPrograms /></Protected>} />
      <Route path="admin/lms" element={<Protected role="admin"><AdminLms /></Protected>} />
      <Route path="admin/curriculum" element={<Protected role="admin"><AdminCurriculum /></Protected>} />
      <Route path="admin/offer-letters" element={<Protected role="admin"><AdminOfferLetters /></Protected>} />
      <Route path="admin/batches" element={<Protected role="admin"><AdminBatches /></Protected>} />
      <Route path="admin/mentors" element={<Protected role="admin"><AdminMentors /></Protected>} />
      <Route path="admin/materials" element={<Protected role="admin"><AdminMaterials /></Protected>} />
      <Route path="admin/assignments" element={<Protected role="admin"><AdminAssignments /></Protected>} />
      <Route path="admin/projects" element={<Protected role="admin"><AdminProjects /></Protected>} />
      <Route path="admin/payments" element={<Protected role="admin"><AdminPayments /></Protected>} />
      <Route path="admin/coupons" element={<Protected role="admin"><AdminCoupons /></Protected>} />
      <Route path="admin/certificates" element={<Protected role="admin"><AdminCertificates /></Protected>} />
      <Route path="admin/testimonials" element={<Protected role="admin"><AdminTestimonials /></Protected>} />
      <Route path="admin/enquiries" element={<Protected role="admin"><AdminEnquiries /></Protected>} />
      <Route path="admin/notifications" element={<Protected role="admin"><AdminNotifications /></Protected>} />
      <Route path="admin/reports" element={<Protected role="admin"><AdminReports /></Protected>} />
      <Route path="admin/settings" element={<Protected role="admin"><AdminSettings /></Protected>} />

      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  );
}
