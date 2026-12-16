export type Role = 'user' | 'staff' | 'admin';
export type ComplaintStatus = 'Pending' | 'In Progress' | 'Resolved' | 'Rejected';
export type Priority = 'Low' | 'Medium' | 'High' | 'Urgent';

export interface Department {
  id: number;
  name: string;
  code: string;
  description: string;
  headEmail: string;
  status: 'active' | 'inactive';
}

export interface StaffMember {
  id: number;
  departmentId: number;
  fullName: string;
  email: string;
  designation: string;
  status: 'active' | 'inactive';
}

export interface CitizenUser {
  id: number;
  fullName: string;
  email: string;
  phone: string;
  address: string;
  status: 'active' | 'suspended';
}

export interface Category {
  id: number;
  name: string;
  description: string;
  slaHours: number;
  status: 'active' | 'inactive';
}

export interface StatusHistoryItem {
  id: number;
  previousStatus: string | null;
  newStatus: ComplaintStatus;
  remarks: string;
  updatedByRole: Role;
  updatedByName: string;
  createdAt: string;
}

export interface Complaint {
  id: number;
  trackingId: string;
  userId: number;
  categoryId: number;
  departmentId: number | null;
  assignedStaffId: number | null;
  title: string;
  description: string;
  priority: Priority;
  attachmentName: string | null;
  status: ComplaintStatus;
  resolutionRemarks: string | null;
  createdAt: string;
  updatedAt: string;
  resolvedAt: string | null;
  history: StatusHistoryItem[];
}

export interface NotificationItem {
  id: number;
  recipientRole: Role;
  recipientId: number;
  complaintId: number | null;
  trackingId: string | null;
  title: string;
  message: string;
  isRead: boolean;
  createdAt: string;
}

export interface FeedbackItem {
  id: number;
  complaintId: number;
  userId: number;
  rating: number;
  message: string;
  createdAt: string;
}

export interface ActivityLog {
  id: number;
  actorRole: Role | 'system';
  actorName: string;
  action: string;
  details: string;
  createdAt: string;
}

export const INITIAL_DEPARTMENTS: Department[] = [
  { id: 1, name: 'Technical Support', code: 'TECH', description: 'Campus Wi-Fi, LMS portal, lab workstations, and email systems.', headEmail: 'tech.head@portal.edu', status: 'active' },
  { id: 2, name: 'Administration', code: 'ADMIN', description: 'ID cards, official certificates, enrollment records, and general office.', headEmail: 'admin.head@portal.edu', status: 'active' },
  { id: 3, name: 'Finance', code: 'FIN', description: 'Tuition fee receipts, scholarship disbursement, and refund processing.', headEmail: 'finance.head@portal.edu', status: 'active' },
  { id: 4, name: 'Academic Department', code: 'ACAD', description: 'Timetable conflicts, examination evaluation, and course registration.', headEmail: 'acad.head@portal.edu', status: 'active' },
  { id: 5, name: 'Infrastructure', code: 'INFRA', description: 'Classroom facilities, electrical maintenance, HVAC, and sanitation.', headEmail: 'infra.head@portal.edu', status: 'active' },
  { id: 6, name: 'Hostel Management', code: 'HOSTEL', description: 'Dormitory rooms, mess quality, water supply, and residential security.', headEmail: 'hostel.head@portal.edu', status: 'active' },
  { id: 7, name: 'Transport Department', code: 'TRANS', description: 'Shuttle bus schedules, route passes, and campus transit safety.', headEmail: 'transport.head@portal.edu', status: 'active' },
];

export const INITIAL_STAFF: StaffMember[] = [
  { id: 1, departmentId: 1, fullName: 'Ananya Deshmukh', email: 'ananya.staff@portal.edu', designation: 'Senior Systems Engineer', status: 'active' },
  { id: 2, departmentId: 5, fullName: 'Vikram Nair', email: 'vikram.staff@portal.edu', designation: 'Facilities Supervisor', status: 'active' },
  { id: 3, departmentId: 3, fullName: 'Priya Menon', email: 'priya.staff@portal.edu', designation: 'Accounts Officer', status: 'active' },
  { id: 4, departmentId: 6, fullName: 'Suresh Verma', email: 'suresh.staff@portal.edu', designation: 'Assistant Warden', status: 'active' },
  { id: 5, departmentId: 4, fullName: 'Meera Iyer', email: 'meera.staff@portal.edu', designation: 'Academic Coordinator', status: 'active' },
];

export const INITIAL_USERS: CitizenUser[] = [
  { id: 1, fullName: 'Aarav Sharma', email: 'aarav.student@portal.edu', phone: '9822011223', address: 'Block B, Hostel Wing 3', status: 'active' },
  { id: 2, fullName: 'Sneha Patil', email: 'sneha.student@portal.edu', phone: '9822011224', address: '14 Residency Road, Pune', status: 'active' },
  { id: 3, fullName: 'Rohan Kulkarni', email: 'rohan.citizen@portal.edu', phone: '9822011225', address: '22 Model Colony, Nashik', status: 'active' },
];

export const INITIAL_CATEGORIES: Category[] = [
  { id: 1, name: 'IT & Network Connectivity', description: 'Wi-Fi downtime, portal login errors, and hardware faults', slaHours: 24, status: 'active' },
  { id: 2, name: 'Fee & Scholarship Billing', description: 'Duplicate payment, refund delay, or scholarship credit issues', slaHours: 72, status: 'active' },
  { id: 3, name: 'Hostel & Mess Facilities', description: 'Room maintenance, hygiene, water, and dining grievances', slaHours: 48, status: 'active' },
  { id: 4, name: 'Academic & Examination', description: 'Grade discrepancies, attendance corrections, and syllabus issues', slaHours: 96, status: 'active' },
  { id: 5, name: 'Campus Infrastructure', description: 'Classroom projectors, electrical fixtures, and seating repairs', slaHours: 48, status: 'active' },
  { id: 6, name: 'Transport & Shuttle', description: 'Bus delays, route coverage, and pass issuance', slaHours: 48, status: 'active' },
];

export const INITIAL_COMPLAINTS: Complaint[] = [
  {
    id: 1,
    trackingId: 'CMP-2026-0001',
    userId: 1,
    categoryId: 1,
    departmentId: 1,
    assignedStaffId: 1,
    title: 'Campus Wi-Fi intermittent in Engineering Block C',
    description: 'Students on the 2nd and 3rd floors experience packet loss and disconnections every 10 minutes during lab sessions.',
    priority: 'High',
    attachmentName: 'block_c_ping_log.pdf',
    status: 'Resolved',
    resolutionRemarks: 'Replaced faulty PoE switch on Floor 2 and rebalanced access point channels. Verified 99.8% uptime over 24h.',
    createdAt: '2026-12-04 09:30',
    updatedAt: '2026-12-08 16:15',
    resolvedAt: '2026-12-08 16:15',
    history: [
      { id: 1, previousStatus: null, newStatus: 'Pending', remarks: 'Complaint submitted by citizen.', updatedByRole: 'user', updatedByName: 'Aarav Sharma', createdAt: '2026-12-04 09:30' },
      { id: 2, previousStatus: 'Pending', newStatus: 'In Progress', remarks: 'Assigned to Technical Support (Ananya Deshmukh).', updatedByRole: 'admin', updatedByName: 'Dr. Rajesh Kulkarni', createdAt: '2026-12-05 11:00' },
      { id: 3, previousStatus: 'In Progress', newStatus: 'Resolved', remarks: 'Replaced faulty PoE switch on Floor 2 and rebalanced access point channels.', updatedByRole: 'staff', updatedByName: 'Ananya Deshmukh', createdAt: '2026-12-08 16:15' },
    ],
  },
  {
    id: 2,
    trackingId: 'CMP-2026-0002',
    userId: 2,
    categoryId: 2,
    departmentId: 3,
    assignedStaffId: 3,
    title: 'Duplicate tuition fee deduction for Semester VI',
    description: 'Online portal timed out during UPI payment, resulting in two debits of INR 42,500. Transaction references attached.',
    priority: 'Urgent',
    attachmentName: 'upi_bank_statement.png',
    status: 'In Progress',
    resolutionRemarks: 'Bank reconciliation batch #412 verified. Refund voucher forwarded to treasury desk for NEFT reversal.',
    createdAt: '2026-12-06 14:20',
    updatedAt: '2026-12-07 10:40',
    resolvedAt: null,
    history: [
      { id: 4, previousStatus: null, newStatus: 'Pending', remarks: 'Complaint submitted by citizen.', updatedByRole: 'user', updatedByName: 'Sneha Patil', createdAt: '2026-12-06 14:20' },
      { id: 5, previousStatus: 'Pending', newStatus: 'In Progress', remarks: 'Assigned to Finance Department (Priya Menon) for urgent reconciliation.', updatedByRole: 'admin', updatedByName: 'Dr. Rajesh Kulkarni', createdAt: '2026-12-07 10:40' },
    ],
  },
  {
    id: 3,
    trackingId: 'CMP-2026-0003',
    userId: 1,
    categoryId: 3,
    departmentId: 6,
    assignedStaffId: 4,
    title: 'Solar water heater malfunction in Hostel Wing B',
    description: 'Hot water supply has been unavailable on the north wing since Monday morning.',
    priority: 'Medium',
    attachmentName: null,
    status: 'In Progress',
    resolutionRemarks: 'Inspection completed. Heating element replacement scheduled with vendor tomorrow at 10:00 AM.',
    createdAt: '2026-12-07 08:15',
    updatedAt: '2026-12-08 13:05',
    resolvedAt: null,
    history: [
      { id: 6, previousStatus: null, newStatus: 'Pending', remarks: 'Complaint submitted by citizen.', updatedByRole: 'user', updatedByName: 'Aarav Sharma', createdAt: '2026-12-07 08:15' },
      { id: 7, previousStatus: 'Pending', newStatus: 'In Progress', remarks: 'Inspection completed. Heating element replacement scheduled.', updatedByRole: 'staff', updatedByName: 'Suresh Verma', createdAt: '2026-12-08 13:05' },
    ],
  },
  {
    id: 4,
    trackingId: 'CMP-2026-0004',
    userId: 3,
    categoryId: 5,
    departmentId: 5,
    assignedStaffId: 2,
    title: 'Lecture Hall 204 projector lamp flickering',
    description: 'HDMI display cuts out intermittently during morning lectures making slides unreadable.',
    priority: 'Medium',
    attachmentName: null,
    status: 'Pending',
    resolutionRemarks: null,
    createdAt: '2026-12-09 10:00',
    updatedAt: '2026-12-09 10:00',
    resolvedAt: null,
    history: [
      { id: 8, previousStatus: null, newStatus: 'Pending', remarks: 'Complaint submitted by citizen.', updatedByRole: 'user', updatedByName: 'Rohan Kulkarni', createdAt: '2026-12-09 10:00' },
    ],
  },
  {
    id: 5,
    trackingId: 'CMP-2026-0005',
    userId: 2,
    categoryId: 4,
    departmentId: 4,
    assignedStaffId: 5,
    title: 'Internal assessment marks mismatch in DBMS course',
    description: 'LMS shows 18/25 while evaluated answer sheet carries 23/25 signed by course instructor.',
    priority: 'High',
    attachmentName: 'answer_sheet_scan.pdf',
    status: 'Resolved',
    resolutionRemarks: 'Verified physical answer script with faculty advisor and updated official ERP gradebook.',
    createdAt: '2026-12-02 11:45',
    updatedAt: '2026-12-09 15:20',
    resolvedAt: '2026-12-09 15:20',
    history: [
      { id: 9, previousStatus: null, newStatus: 'Pending', remarks: 'Complaint submitted by citizen.', updatedByRole: 'user', updatedByName: 'Sneha Patil', createdAt: '2026-12-02 11:45' },
      { id: 10, previousStatus: 'Pending', newStatus: 'Resolved', remarks: 'Verified physical answer script and updated ERP gradebook.', updatedByRole: 'staff', updatedByName: 'Meera Iyer', createdAt: '2026-12-09 15:20' },
    ],
  },
  {
    id: 6,
    trackingId: 'CMP-2026-0006',
    userId: 3,
    categoryId: 6,
    departmentId: 7,
    assignedStaffId: null,
    title: 'Route 4 evening shuttle departs 10 minutes early',
    description: 'Evening 5:30 PM bus left the main gate at 5:20 PM twice this week, leaving commuters stranded.',
    priority: 'Low',
    attachmentName: null,
    status: 'Rejected',
    resolutionRemarks: 'GPS telemetry logs confirm departure at 5:31 PM and 5:32 PM; complainant was waiting at secondary stop.',
    createdAt: '2026-12-01 18:10',
    updatedAt: '2026-12-07 09:00',
    resolvedAt: '2026-12-07 09:00',
    history: [
      { id: 11, previousStatus: null, newStatus: 'Pending', remarks: 'Complaint submitted by citizen.', updatedByRole: 'user', updatedByName: 'Rohan Kulkarni', createdAt: '2026-12-01 18:10' },
      { id: 12, previousStatus: 'Pending', newStatus: 'Rejected', remarks: 'GPS telemetry logs confirm bus departed on schedule.', updatedByRole: 'admin', updatedByName: 'Dr. Rajesh Kulkarni', createdAt: '2026-12-07 09:00' },
    ],
  },
  {
    id: 7,
    trackingId: 'CMP-2026-0007',
    userId: 1,
    categoryId: 5,
    departmentId: 5,
    assignedStaffId: 2,
    title: 'Drinking water cooler leakage near Central Library',
    description: 'Flooring near the east reading room entrance is slippery due to continuous drain pipe drip.',
    priority: 'High',
    attachmentName: 'cooler_photo.jpg',
    status: 'Resolved',
    resolutionRemarks: 'Replaced cracked outlet valve and sanitized surrounding corridor.',
    createdAt: '2026-11-28 09:00',
    updatedAt: '2026-12-05 14:30',
    resolvedAt: '2026-12-05 14:30',
    history: [
      { id: 13, previousStatus: null, newStatus: 'Pending', remarks: 'Complaint submitted by citizen.', updatedByRole: 'user', updatedByName: 'Aarav Sharma', createdAt: '2026-11-28 09:00' },
      { id: 14, previousStatus: 'Pending', newStatus: 'Resolved', remarks: 'Replaced cracked outlet valve and sanitized surrounding corridor.', updatedByRole: 'staff', updatedByName: 'Vikram Nair', createdAt: '2026-12-05 14:30' },
    ],
  },
  {
    id: 8,
    trackingId: 'CMP-2026-0008',
    userId: 2,
    categoryId: 1,
    departmentId: 1,
    assignedStaffId: null,
    title: 'Student email MFA reset request pending 48 hours',
    description: 'Unable to access institutional Microsoft 365 account after changing mobile handset.',
    priority: 'Medium',
    attachmentName: null,
    status: 'Pending',
    resolutionRemarks: null,
    createdAt: '2026-12-10 08:00',
    updatedAt: '2026-12-10 08:00',
    resolvedAt: null,
    history: [
      { id: 15, previousStatus: null, newStatus: 'Pending', remarks: 'Complaint submitted by citizen.', updatedByRole: 'user', updatedByName: 'Sneha Patil', createdAt: '2026-12-10 08:00' },
    ],
  },
];

export const INITIAL_NOTIFICATIONS: NotificationItem[] = [
  { id: 1, recipientRole: 'user', recipientId: 1, complaintId: 1, trackingId: 'CMP-2026-0001', title: 'Complaint Resolved: CMP-2026-0001', message: 'Your complaint regarding Campus Wi-Fi has been resolved. Please share your feedback.', isRead: false, createdAt: '2026-12-08 16:15' },
  { id: 2, recipientRole: 'user', recipientId: 1, complaintId: 3, trackingId: 'CMP-2026-0003', title: 'Status Updated: CMP-2026-0003', message: 'Suresh Verma updated status to In Progress with vendor schedule.', isRead: false, createdAt: '2026-12-08 13:05' },
  { id: 3, recipientRole: 'staff', recipientId: 1, complaintId: 1, trackingId: 'CMP-2026-0001', title: 'Assigned Complaint: CMP-2026-0001', message: 'Admin assigned Campus Wi-Fi intermittent in Engineering Block C to you.', isRead: true, createdAt: '2026-12-05 11:00' },
  { id: 4, recipientRole: 'admin', recipientId: 1, complaintId: 8, trackingId: 'CMP-2026-0008', title: 'New Complaint Filed: CMP-2026-0008', message: 'Sneha Patil submitted a new complaint in IT & Network Connectivity.', isRead: false, createdAt: '2026-12-10 08:00' },
];

export const INITIAL_FEEDBACK: FeedbackItem[] = [
  { id: 1, complaintId: 1, userId: 1, rating: 5, message: 'Prompt diagnosis and permanent fix. Wi-Fi speeds in Block C are stable now.', createdAt: '2026-12-09 10:15' },
  { id: 2, complaintId: 7, userId: 1, rating: 4, message: 'Issue was fixed cleanly, though signage could have been placed earlier.', createdAt: '2026-12-06 11:30' },
];

export const INITIAL_LOGS: ActivityLog[] = [
  { id: 1, actorRole: 'admin', actorName: 'Dr. Rajesh Kulkarni', action: 'ASSIGN_COMPLAINT', details: 'Assigned CMP-2026-0002 to Finance / Priya Menon', createdAt: '2026-12-07 10:40' },
  { id: 2, actorRole: 'staff', actorName: 'Ananya Deshmukh', action: 'RESOLVE_COMPLAINT', details: 'Marked CMP-2026-0001 as Resolved', createdAt: '2026-12-08 16:15' },
  { id: 3, actorRole: 'staff', actorName: 'Meera Iyer', action: 'RESOLVE_COMPLAINT', details: 'Marked CMP-2026-0005 as Resolved', createdAt: '2026-12-09 15:20' },
  { id: 4, actorRole: 'user', actorName: 'Sneha Patil', action: 'SUBMIT_COMPLAINT', details: 'Submitted CMP-2026-0008', createdAt: '2026-12-10 08:00' },
];
