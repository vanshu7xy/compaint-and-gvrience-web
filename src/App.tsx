import React, { useMemo, useState } from 'react';
import {
  Bell,
  Building2,
  CheckCircle2,
  ClipboardList,
  Clock,
  Download,
  FileCode2,
  FilePlus2,
  FolderOpen,
  LayoutDashboard,
  Menu,
  Search,
  Shield,
  Star,
  Tags,
  UserCheck,
  UserCog,
  Users,
  X,
} from 'lucide-react';
import {
  ActivityLog,
  Category,
  CitizenUser,
  Complaint,
  ComplaintStatus,
  Department,
  FeedbackItem,
  INITIAL_CATEGORIES,
  INITIAL_COMPLAINTS,
  INITIAL_DEPARTMENTS,
  INITIAL_FEEDBACK,
  INITIAL_LOGS,
  INITIAL_NOTIFICATIONS,
  INITIAL_STAFF,
  INITIAL_USERS,
  NotificationItem,
  Priority,
  Role,
  StaffMember,
} from './data/mockPortalData';
import { AnalyticsCharts } from './components/AnalyticsCharts';
import { SourceExplorer } from './components/SourceExplorer';

type NavTab =
  | 'dashboard'
  | 'submit'
  | 'complaints'
  | 'track'
  | 'departments'
  | 'staff'
  | 'users'
  | 'categories'
  | 'reports'
  | 'feedback'
  | 'notifications'
  | 'codebase';

const STATUS_COLOR: Record<ComplaintStatus, string> = {
  Pending: 'text-amber-700',
  'In Progress': 'text-blue-700',
  Resolved: 'text-emerald-700',
  Rejected: 'text-red-700',
};

const PRIORITY_COLOR: Record<Priority, string> = {
  Urgent: 'text-red-700',
  High: 'text-orange-700',
  Medium: 'text-blue-700',
  Low: 'text-slate-600',
};

export default function App() {
  const [role, setRole] = useState<Role>('admin');
  const [activeTab, setActiveTab] = useState<NavTab>('dashboard');
  const [sidebarOpen, setSidebarOpen] = useState(false);

  const [departments, setDepartments] = useState<Department[]>(INITIAL_DEPARTMENTS);
  const [staff, setStaff] = useState<StaffMember[]>(INITIAL_STAFF);
  const [users, setUsers] = useState<CitizenUser[]>(INITIAL_USERS);
  const [categories, setCategories] = useState<Category[]>(INITIAL_CATEGORIES);
  const [complaints, setComplaints] = useState<Complaint[]>(INITIAL_COMPLAINTS);
  const [notifications, setNotifications] = useState<NotificationItem[]>(INITIAL_NOTIFICATIONS);
  const [feedback, setFeedback] = useState<FeedbackItem[]>(INITIAL_FEEDBACK);
  const [logs, setLogs] = useState<ActivityLog[]>(INITIAL_LOGS);

  const [toast, setToast] = useState<string | null>(null);
  const [searchQuery, setSearchQuery] = useState('');
  const [statusFilter, setStatusFilter] = useState<string>('');
  const [selectedComplaintId, setSelectedComplaintId] = useState<number | null>(null);

  // Submit complaint form state
  const [newTitle, setNewTitle] = useState('');
  const [newCatId, setNewCatId] = useState<number>(1);
  const [newPriority, setNewPriority] = useState<Priority>('Medium');
  const [newDesc, setNewDesc] = useState('');
  const [newFileName, setNewFileName] = useState<string | null>(null);

  // Track search
  const [trackInput, setTrackInput] = useState('CMP-2026-0001');

  // Feedback form
  const [fbComplaintId, setFbComplaintId] = useState<number>(5);
  const [fbRating, setFbRating] = useState<number>(5);
  const [fbMessage, setFbMessage] = useState('');

  // Department & Category modals
  const [newDeptName, setNewDeptName] = useState('');
  const [newDeptCode, setNewDeptCode] = useState('');
  const [newCatName, setNewCatName] = useState('');

  const showToast = (msg: string) => {
    setToast(msg);
    setTimeout(() => setToast(null), 4000);
  };

  // Active simulated identity per role
  const currentActorId = role === 'user' ? 1 : role === 'staff' ? 1 : 1;
  const currentActorName =
    role === 'user'
      ? users.find((u) => u.id === 1)?.fullName ?? 'Aarav Sharma'
      : role === 'staff'
      ? staff.find((s) => s.id === 1)?.fullName ?? 'Ananya Deshmukh'
      : 'Dr. Rajesh Kulkarni';

  const roleNotifications = useMemo(
    () => notifications.filter((n) => n.recipientRole === role && n.recipientId === currentActorId),
    [notifications, role, currentActorId]
  );
  const unreadCount = roleNotifications.filter((n) => !n.isRead).length;

  const visibleComplaints = useMemo(() => {
    let list = complaints;
    if (role === 'user') {
      list = list.filter((c) => c.userId === 1);
    } else if (role === 'staff') {
      list = list.filter((c) => c.assignedStaffId === 1);
    }
    if (searchQuery.trim()) {
      const q = searchQuery.toLowerCase();
      list = list.filter(
        (c) =>
          c.trackingId.toLowerCase().includes(q) ||
          c.title.toLowerCase().includes(q) ||
          (users.find((u) => u.id === c.userId)?.fullName.toLowerCase().includes(q) ?? false)
      );
    }
    if (statusFilter) {
      list = list.filter((c) => c.status === statusFilter);
    }
    return list;
  }, [complaints, role, searchQuery, statusFilter, users]);

  const selectedComplaint = complaints.find((c) => c.id === selectedComplaintId) ?? null;

  const handleRoleSwitch = (nextRole: Role) => {
    setRole(nextRole);
    setSelectedComplaintId(null);
    setSearchQuery('');
    setStatusFilter('');
    if (activeTab === 'codebase') return;
    setActiveTab('dashboard');
  };

  const handleCreateComplaint = (e: React.FormEvent) => {
    e.preventDefault();
    if (newTitle.trim().length < 5 || newDesc.trim().length < 15) {
      showToast('Please enter a title (5+ chars) and detailed description (15+ chars).');
      return;
    }
    const nextId = Math.max(0, ...complaints.map((c) => c.id)) + 1;
    const trackingId = `CMP-2026-${String(nextId).padStart(4, '0')}`;
    const now = '2026-12-10 09:56';
    const created: Complaint = {
      id: nextId,
      trackingId,
      userId: 1,
      categoryId: newCatId,
      departmentId: null,
      assignedStaffId: null,
      title: newTitle.trim(),
      description: newDesc.trim(),
      priority: newPriority,
      attachmentName: newFileName,
      status: 'Pending',
      resolutionRemarks: null,
      createdAt: now,
      updatedAt: now,
      resolvedAt: null,
      history: [
        {
          id: Date.now(),
          previousStatus: null,
          newStatus: 'Pending',
          remarks: 'Complaint submitted by citizen.',
          updatedByRole: 'user',
          updatedByName: currentActorName,
          createdAt: now,
        },
      ],
    };
    setComplaints((prev) => [created, ...prev]);
    setNotifications((prev) => [
      {
        id: Date.now(),
        recipientRole: 'user',
        recipientId: 1,
        complaintId: nextId,
        trackingId,
        title: `Complaint Submitted: ${trackingId}`,
        message: `Your grievance "${created.title}" has been queued for review.`,
        isRead: false,
        createdAt: now,
      },
      {
        id: Date.now() + 1,
        recipientRole: 'admin',
        recipientId: 1,
        complaintId: nextId,
        trackingId,
        title: `New Complaint Filed: ${trackingId}`,
        message: `${currentActorName} submitted "${created.title}".`,
        isRead: false,
        createdAt: now,
      },
      ...prev,
    ]);
    setLogs((prev) => [
      {
        id: Date.now(),
        actorRole: 'user',
        actorName: currentActorName,
        action: 'SUBMIT_COMPLAINT',
        details: `Submitted ${trackingId}`,
        createdAt: now,
      },
      ...prev,
    ]);
    setNewTitle('');
    setNewDesc('');
    setNewFileName(null);
    setTrackInput(trackingId);
    setActiveTab('track');
    showToast(`Complaint submitted! Tracking ID: ${trackingId}`);
  };

  const handleUpdateComplaint = (
    cid: number,
    updates: {
      departmentId?: number | null;
      assignedStaffId?: number | null;
      status: ComplaintStatus;
      remarks: string;
    }
  ) => {
    const now = '2026-12-10 09:58';
    setComplaints((prev) =>
      prev.map((c) => {
        if (c.id !== cid) return c;
        const nextHistory = [
          ...c.history,
          {
            id: Date.now(),
            previousStatus: c.status,
            newStatus: updates.status,
            remarks: updates.remarks || 'Updated status.',
            updatedByRole: role,
            updatedByName: currentActorName,
            createdAt: now,
          },
        ];
        return {
          ...c,
          departmentId: updates.departmentId !== undefined ? updates.departmentId : c.departmentId,
          assignedStaffId: updates.assignedStaffId !== undefined ? updates.assignedStaffId : c.assignedStaffId,
          status: updates.status,
          resolutionRemarks: updates.remarks || c.resolutionRemarks,
          updatedAt: now,
          resolvedAt: updates.status === 'Resolved' ? c.resolvedAt ?? now : c.resolvedAt,
          history: nextHistory,
        };
      })
    );

    const target = complaints.find((c) => c.id === cid);
    if (target) {
      setNotifications((prev) => [
        {
          id: Date.now(),
          recipientRole: 'user',
          recipientId: target.userId,
          complaintId: cid,
          trackingId: target.trackingId,
          title: `Update on ${target.trackingId}: ${updates.status}`,
          message: updates.remarks || `Status changed to ${updates.status}.`,
          isRead: false,
          createdAt: now,
        },
        ...prev,
      ]);
      setLogs((prev) => [
        {
          id: Date.now(),
          actorRole: role,
          actorName: currentActorName,
          action: 'UPDATE_COMPLAINT',
          details: `${target.trackingId} -> ${updates.status}`,
          createdAt: now,
        },
        ...prev,
      ]);
      showToast(`${target.trackingId} updated to ${updates.status}.`);
    }
    setSelectedComplaintId(null);
  };

  const handleSubmitFeedback = (e: React.FormEvent) => {
    e.preventDefault();
    if (feedback.some((f) => f.complaintId === fbComplaintId)) {
      showToast('Feedback has already been submitted for this complaint.');
      return;
    }
    if (fbMessage.trim().length < 5) {
      showToast('Please write a brief feedback message.');
      return;
    }
    setFeedback((prev) => [
      {
        id: Date.now(),
        complaintId: fbComplaintId,
        userId: 1,
        rating: fbRating,
        message: fbMessage.trim(),
        createdAt: '2026-12-10 09:59',
      },
      ...prev,
    ]);
    setFbMessage('');
    showToast('Thank you! Your resolution rating has been saved.');
  };

  const handleExportCsv = () => {
    const headers = ['Tracking ID', 'Title', 'Citizen', 'Category', 'Department', 'Status', 'Priority', 'Created At'];
    const rows = complaints.map((c) => [
      c.trackingId,
      `"${c.title.replace(/"/g, '""')}"`,
      users.find((u) => u.id === c.userId)?.fullName ?? '',
      categories.find((cat) => cat.id === c.categoryId)?.name ?? '',
      departments.find((d) => d.id === c.departmentId)?.name ?? 'Unassigned',
      c.status,
      c.priority,
      c.createdAt,
    ]);
    const csv = [headers.join(','), ...rows.map((r) => r.join(','))].join('\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'grievance_report_preview.csv';
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
    showToast('CSV report exported.');
  };

  const navItems: { id: NavTab; label: string; icon: React.ReactNode }[] =
    role === 'admin'
      ? [
          { id: 'dashboard', label: 'Dashboard', icon: <LayoutDashboard className="w-4 h-4" /> },
          { id: 'complaints', label: 'Complaints', icon: <FolderOpen className="w-4 h-4" /> },
          { id: 'departments', label: 'Departments', icon: <Building2 className="w-4 h-4" /> },
          { id: 'staff', label: 'Staff', icon: <UserCheck className="w-4 h-4" /> },
          { id: 'users', label: 'Users', icon: <Users className="w-4 h-4" /> },
          { id: 'categories', label: 'Categories', icon: <Tags className="w-4 h-4" /> },
          { id: 'reports', label: 'Reports', icon: <ClipboardList className="w-4 h-4" /> },
          { id: 'feedback', label: 'Feedback', icon: <Star className="w-4 h-4" /> },
          { id: 'notifications', label: 'Notifications', icon: <Bell className="w-4 h-4" /> },
          { id: 'codebase', label: 'PHP & SQL Files', icon: <FileCode2 className="w-4 h-4" /> },
        ]
      : role === 'staff'
      ? [
          { id: 'dashboard', label: 'Dashboard', icon: <LayoutDashboard className="w-4 h-4" /> },
          { id: 'complaints', label: 'Assigned Cases', icon: <ClipboardList className="w-4 h-4" /> },
          { id: 'notifications', label: 'Notifications', icon: <Bell className="w-4 h-4" /> },
          { id: 'codebase', label: 'PHP & SQL Files', icon: <FileCode2 className="w-4 h-4" /> },
        ]
      : [
          { id: 'dashboard', label: 'Dashboard', icon: <LayoutDashboard className="w-4 h-4" /> },
          { id: 'submit', label: 'Submit Complaint', icon: <FilePlus2 className="w-4 h-4" /> },
          { id: 'complaints', label: 'My Complaints', icon: <FolderOpen className="w-4 h-4" /> },
          { id: 'track', label: 'Track Complaint', icon: <Search className="w-4 h-4" /> },
          { id: 'feedback', label: 'Feedback', icon: <Star className="w-4 h-4" /> },
          { id: 'notifications', label: 'Notifications', icon: <Bell className="w-4 h-4" /> },
          { id: 'codebase', label: 'PHP & SQL Files', icon: <FileCode2 className="w-4 h-4" /> },
        ];

  const trackedComplaint = complaints.find(
    (c) => c.trackingId.toLowerCase() === trackInput.trim().toLowerCase()
  );

  const resolvedRate = complaints.length
    ? Math.round((complaints.filter((c) => c.status === 'Resolved').length / complaints.length) * 100)
    : 0;

  return (
    <div className="min-h-screen flex bg-[#f4f6f9] text-slate-900">
      {/* Sidebar */}
      <aside
        className={`fixed inset-y-0 left-0 z-40 w-64 bg-slate-900 text-slate-300 flex flex-col transition-transform duration-200 lg:translate-x-0 ${
          sidebarOpen ? 'translate-x-0' : '-translate-x-full'
        }`}
      >
        <div className="h-16 px-5 border-b border-slate-800 flex items-center justify-between">
          <div className="flex items-center gap-3">
            <div className="w-9 h-9 rounded-lg bg-blue-700 text-white grid place-items-center shrink-0">
              <Shield className="w-5 h-5" />
            </div>
            <div>
              <div className="text-sm font-bold text-white leading-tight">GrievanceDesk</div>
              <div className="text-[11px] text-slate-400">Enterprise Portal</div>
            </div>
          </div>
          <button
            type="button"
            onClick={() => setSidebarOpen(false)}
            className="lg:hidden text-slate-400 hover:text-white cursor-pointer"
            aria-label="Close sidebar"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        <div className="px-5 pt-5 pb-2 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
          {role} Portal
        </div>

        <nav className="flex-1 overflow-y-auto px-3 space-y-1">
          {navItems.map((item) => {
            const active = activeTab === item.id;
            return (
              <button
                key={item.id}
                type="button"
                onClick={() => {
                  setActiveTab(item.id);
                  setSidebarOpen(false);
                }}
                className={`w-full flex items-center gap-3 px-3.5 py-2.5 rounded-lg text-sm font-medium transition-colors cursor-pointer ${
                  active ? 'bg-blue-700 text-white' : 'text-slate-300 hover:bg-slate-800 hover:text-white'
                }`}
              >
                {item.icon}
                <span className="truncate">{item.label}</span>
              </button>
            );
          })}
        </nav>

        <div className="p-4 border-t border-slate-800 text-xs text-slate-400">
          <div className="font-semibold text-slate-200 mb-1">XAMPP Deliverable Ready</div>
          <div>Use PHP &amp; SQL Files tab to download the full XAMPP ZIP.</div>
        </div>
      </aside>

      {sidebarOpen && (
        <div
          className="fixed inset-0 z-30 bg-slate-900/50 lg:hidden"
          onClick={() => setSidebarOpen(false)}
        />
      )}

      {/* Main Content */}
      <div className="flex-1 lg:ml-64 flex flex-col min-w-0">
        <header className="h-16 bg-white border-b border-slate-200 px-4 sm:px-6 flex items-center justify-between gap-4 sticky top-0 z-20">
          <div className="flex items-center gap-3 min-w-0">
            <button
              type="button"
              onClick={() => setSidebarOpen(true)}
              className="lg:hidden p-2 rounded-lg border border-slate-200 text-slate-700 cursor-pointer"
              aria-label="Open menu"
            >
              <Menu className="w-5 h-5" />
            </button>
            <div className="text-sm text-slate-500 truncate">
              <span className="capitalize">{role}</span>
              <span className="mx-2">/</span>
              <span className="font-semibold text-slate-900">
                {navItems.find((n) => n.id === activeTab)?.label ?? 'Dashboard'}
              </span>
            </div>
          </div>

          <div className="flex items-center gap-3 shrink-0">
            {/* Role Switcher */}
            <div className="flex items-center bg-slate-100 p-1 rounded-lg border border-slate-200">
              {(['user', 'staff', 'admin'] as Role[]).map((r) => (
                <button
                  key={r}
                  type="button"
                  onClick={() => handleRoleSwitch(r)}
                  className={`px-2.5 py-1 text-xs font-semibold rounded-md capitalize transition-colors whitespace-nowrap cursor-pointer ${
                    role === r ? 'bg-white text-blue-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'
                  }`}
                >
                  {r}
                </button>
              ))}
            </div>

            <button
              type="button"
              onClick={() => setActiveTab('notifications')}
              className="relative p-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 cursor-pointer"
              aria-label="Notifications"
            >
              <Bell className="w-4 h-4" />
              {unreadCount > 0 && (
                <span className="absolute -top-1.5 -right-1.5 bg-red-600 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full leading-none">
                  {unreadCount}
                </span>
              )}
            </button>

            <div className="hidden sm:flex items-center gap-2 pl-2 border-l border-slate-200">
              <div className="w-8 h-8 rounded-lg bg-blue-700 text-white text-xs font-bold grid place-items-center">
                {currentActorName.charAt(0)}
              </div>
              <div className="text-left">
                <div className="text-xs font-semibold text-slate-900 leading-tight">{currentActorName}</div>
                <div className="text-[11px] text-slate-500 capitalize">{role}</div>
              </div>
            </div>
          </div>
        </header>

        <main className="flex-1 p-4 sm:p-6 space-y-6 max-w-[1440px] w-full mx-auto">
          {toast && (
            <div className="bg-slate-900 text-white px-4 py-3 rounded-lg text-sm flex items-center justify-between gap-4">
              <span>{toast}</span>
              <button type="button" onClick={() => setToast(null)} className="text-slate-400 hover:text-white cursor-pointer">
                <X className="w-4 h-4" />
              </button>
            </div>
          )}

          {activeTab === 'codebase' && <SourceExplorer />}

          {activeTab === 'dashboard' && (
            <div className="space-y-6">
              <div className="flex flex-wrap items-center justify-between gap-4">
                <div>
                  <h1 className="text-xl font-bold text-slate-900">
                    {role === 'admin'
                      ? 'Enterprise Grievance Overview'
                      : role === 'staff'
                      ? 'Staff Investigation Desk'
                      : `Welcome, ${currentActorName}`}
                  </h1>
                  <p className="text-sm text-slate-500 mt-0.5">
                    {role === 'admin'
                      ? 'Monitor complaints, assign departments and staff, and inspect resolution metrics.'
                      : role === 'staff'
                      ? 'Investigate complaints assigned to you and record official resolution remarks.'
                      : 'Submit grievances, track case timelines, and rate completed resolutions.'}
                  </p>
                </div>
                <div className="flex items-center gap-2">
                  {role === 'user' && (
                    <button
                      type="button"
                      onClick={() => setActiveTab('submit')}
                      className="inline-flex items-center gap-2 px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white text-sm font-semibold rounded-lg cursor-pointer whitespace-nowrap"
                    >
                      <FilePlus2 className="w-4 h-4" />
                      Submit Complaint
                    </button>
                  )}
                  <button
                    type="button"
                    onClick={() => setActiveTab('codebase')}
                    className="inline-flex items-center gap-2 px-4 py-2 bg-white border border-slate-200 hover:bg-slate-50 text-slate-800 text-sm font-semibold rounded-lg cursor-pointer whitespace-nowrap"
                  >
                    <FileCode2 className="w-4 h-4 text-blue-700" />
                    Get XAMPP PHP + SQL Code
                  </button>
                </div>
              </div>

              <div className="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div className="bg-white border border-slate-200 rounded-xl p-4 flex items-center justify-between">
                  <div>
                    <div className="text-xs font-medium text-slate-500">Total Cases</div>
                    <div className="text-2xl font-bold font-mono-data mt-1">{visibleComplaints.length}</div>
                  </div>
                  <div className="w-10 h-10 rounded-lg bg-blue-50 text-blue-700 grid place-items-center">
                    <FolderOpen className="w-5 h-5" />
                  </div>
                </div>
                <div className="bg-white border border-slate-200 rounded-xl p-4 flex items-center justify-between">
                  <div>
                    <div className="text-xs font-medium text-slate-500">Pending</div>
                    <div className="text-2xl font-bold font-mono-data mt-1">
                      {visibleComplaints.filter((c) => c.status === 'Pending').length}
                    </div>
                  </div>
                  <div className="w-10 h-10 rounded-lg bg-amber-50 text-amber-700 grid place-items-center">
                    <Clock className="w-5 h-5" />
                  </div>
                </div>
                <div className="bg-white border border-slate-200 rounded-xl p-4 flex items-center justify-between">
                  <div>
                    <div className="text-xs font-medium text-slate-500">In Progress</div>
                    <div className="text-2xl font-bold font-mono-data mt-1">
                      {visibleComplaints.filter((c) => c.status === 'In Progress').length}
                    </div>
                  </div>
                  <div className="w-10 h-10 rounded-lg bg-sky-50 text-sky-700 grid place-items-center">
                    <UserCog className="w-5 h-5" />
                  </div>
                </div>
                <div className="bg-white border border-slate-200 rounded-xl p-4 flex items-center justify-between">
                  <div>
                    <div className="text-xs font-medium text-slate-500">Resolved</div>
                    <div className="text-2xl font-bold font-mono-data mt-1">
                      {visibleComplaints.filter((c) => c.status === 'Resolved').length}
                    </div>
                  </div>
                  <div className="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-700 grid place-items-center">
                    <CheckCircle2 className="w-5 h-5" />
                  </div>
                </div>
              </div>

              {role === 'admin' && (
                <AnalyticsCharts
                  complaints={complaints}
                  departments={departments}
                  categories={categories}
                />
              )}

              <div className="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <div className="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                  <h2 className="text-sm font-bold text-slate-900">Recent Grievances</h2>
                  <button
                    type="button"
                    onClick={() => setActiveTab('complaints')}
                    className="text-xs font-semibold text-blue-700 hover:underline cursor-pointer"
                  >
                    View all
                  </button>
                </div>
                <div className="overflow-x-auto">
                  <table className="w-full text-left border-collapse">
                    <thead>
                      <tr className="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500">
                        <th className="py-3 px-4">Tracking ID</th>
                        <th className="py-3 px-4">Subject</th>
                        <th className="py-3 px-4">Department</th>
                        <th className="py-3 px-4">Priority</th>
                        <th className="py-3 px-4">Status</th>
                        <th className="py-3 px-4 text-right">Action</th>
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-slate-100 text-sm">
                      {visibleComplaints.slice(0, 6).map((c) => (
                        <tr key={c.id} className="hover:bg-slate-50/70">
                          <td className="py-3 px-4 font-mono-data text-xs font-semibold text-slate-900 whitespace-nowrap">
                            {c.trackingId}
                          </td>
                          <td className="py-3 px-4">
                            <div className="font-semibold text-slate-900 text-sm">{c.title}</div>
                            <div className="text-xs text-slate-500">
                              {users.find((u) => u.id === c.userId)?.fullName} ·{' '}
                              {categories.find((cat) => cat.id === c.categoryId)?.name}
                            </div>
                          </td>
                          <td className="py-3 px-4 text-xs text-slate-600">
                            {departments.find((d) => d.id === c.departmentId)?.name ?? 'Unassigned'}
                          </td>
                          <td className={`py-3 px-4 text-xs font-semibold ${PRIORITY_COLOR[c.priority]}`}>
                            {c.priority}
                          </td>
                          <td className={`py-3 px-4 text-xs font-semibold whitespace-nowrap ${STATUS_COLOR[c.status]}`}>
                            {c.status}
                          </td>
                          <td className="py-3 px-4 text-right">
                            <button
                              type="button"
                              onClick={() => setSelectedComplaintId(c.id)}
                              className="px-3 py-1.5 text-xs font-semibold text-blue-700 border border-blue-200 rounded-lg hover:bg-blue-50 cursor-pointer"
                            >
                              {role === 'user' ? 'Details' : 'Manage'}
                            </button>
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          )}

          {activeTab === 'complaints' && (
            <div className="bg-white border border-slate-200 rounded-xl overflow-hidden">
              <div className="p-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-base font-bold text-slate-900">
                  {role === 'admin'
                    ? 'All Complaints'
                    : role === 'staff'
                    ? 'Assigned Complaints'
                    : 'My Submitted Complaints'}
                </h1>
                <div className="flex flex-wrap items-center gap-2">
                  <input
                    type="text"
                    value={searchQuery}
                    onChange={(e) => setSearchQuery(e.target.value)}
                    placeholder="Search tracking ID or subject..."
                    className="px-3 py-1.5 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-600"
                  />
                  <select
                    value={statusFilter}
                    onChange={(e) => setStatusFilter(e.target.value)}
                    className="px-3 py-1.5 text-sm border border-slate-300 rounded-lg bg-white"
                  >
                    <option value="">All Statuses</option>
                    <option value="Pending">Pending</option>
                    <option value="In Progress">In Progress</option>
                    <option value="Resolved">Resolved</option>
                    <option value="Rejected">Rejected</option>
                  </select>
                </div>
              </div>

              <div className="overflow-x-auto">
                <table className="w-full text-left border-collapse">
                  <thead>
                    <tr className="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500">
                      <th className="py-3 px-4">Tracking ID</th>
                      <th className="py-3 px-4">Subject &amp; Category</th>
                      <th className="py-3 px-4">Department / Officer</th>
                      <th className="py-3 px-4">Status</th>
                      <th className="py-3 px-4">Submitted</th>
                      <th className="py-3 px-4 text-right">Action</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-100 text-sm">
                    {visibleComplaints.length === 0 ? (
                      <tr>
                        <td colSpan={6} className="py-10 text-center text-sm text-slate-500">
                          No complaints match your filters.
                        </td>
                      </tr>
                    ) : (
                      visibleComplaints.map((c) => (
                        <tr key={c.id} className="hover:bg-slate-50/70">
                          <td className="py-3 px-4 font-mono-data text-xs font-semibold">{c.trackingId}</td>
                          <td className="py-3 px-4">
                            <div className="font-semibold text-slate-900">{c.title}</div>
                            <div className="text-xs text-slate-500">
                              {users.find((u) => u.id === c.userId)?.fullName} ·{' '}
                              {categories.find((cat) => cat.id === c.categoryId)?.name}
                            </div>
                          </td>
                          <td className="py-3 px-4 text-xs">
                            <div className="text-slate-800">
                              {departments.find((d) => d.id === c.departmentId)?.name ?? 'Unassigned'}
                            </div>
                            <div className="text-slate-500">
                              {staff.find((s) => s.id === c.assignedStaffId)?.fullName ?? 'No officer'}
                            </div>
                          </td>
                          <td className={`py-3 px-4 text-xs font-semibold ${STATUS_COLOR[c.status]}`}>
                            {c.status}
                          </td>
                          <td className="py-3 px-4 text-xs font-mono-data text-slate-500">{c.createdAt}</td>
                          <td className="py-3 px-4 text-right">
                            <button
                              type="button"
                              onClick={() => setSelectedComplaintId(c.id)}
                              className="px-3 py-1.5 text-xs font-semibold text-blue-700 border border-blue-200 rounded-lg hover:bg-blue-50 cursor-pointer"
                            >
                              {role === 'user' ? 'Inspect' : 'Review / Update'}
                            </button>
                          </td>
                        </tr>
                      ))
                    )}
                  </tbody>
                </table>
              </div>
            </div>
          )}

          {activeTab === 'submit' && (
            <div className="max-w-3xl bg-white border border-slate-200 rounded-xl p-6">
              <h1 className="text-lg font-bold text-slate-900 mb-1">Submit a New Complaint</h1>
              <p className="text-sm text-slate-500 mb-5">
                Provide complete details and optional supporting evidence. A unique tracking ID will be generated immediately.
              </p>
              <form onSubmit={handleCreateComplaint} className="space-y-4">
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1.5">Complaint Title</label>
                  <input
                    type="text"
                    value={newTitle}
                    onChange={(e) => setNewTitle(e.target.value)}
                    placeholder="Concise summary of the grievance"
                    className="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-600"
                    required
                  />
                </div>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div>
                    <label className="block text-xs font-semibold text-slate-700 mb-1.5">Category</label>
                    <select
                      value={newCatId}
                      onChange={(e) => setNewCatId(Number(e.target.value))}
                      className="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-lg bg-white"
                    >
                      {categories.map((cat) => (
                        <option key={cat.id} value={cat.id}>
                          {cat.name} (SLA {cat.slaHours}h)
                        </option>
                      ))}
                    </select>
                  </div>
                  <div>
                    <label className="block text-xs font-semibold text-slate-700 mb-1.5">Priority</label>
                    <select
                      value={newPriority}
                      onChange={(e) => setNewPriority(e.target.value as Priority)}
                      className="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-lg bg-white"
                    >
                      {(['Low', 'Medium', 'High', 'Urgent'] as Priority[]).map((p) => (
                        <option key={p} value={p}>
                          {p}
                        </option>
                      ))}
                    </select>
                  </div>
                </div>
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1.5">Detailed Description</label>
                  <textarea
                    rows={4}
                    value={newDesc}
                    onChange={(e) => setNewDesc(e.target.value)}
                    placeholder="Explain the issue, location, dates, and expected action..."
                    className="w-full px-3.5 py-2 text-sm border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-600"
                    required
                  />
                </div>
                <div>
                  <label className="block text-xs font-semibold text-slate-700 mb-1.5">
                    Supporting Attachment (JPG, PNG, PDF, DOCX)
                  </label>
                  <input
                    type="file"
                    accept=".jpg,.jpeg,.png,.pdf,.doc,.docx"
                    onChange={(e) => setNewFileName(e.target.files?.[0]?.name ?? null)}
                    className="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-blue-50 file:text-blue-700 file:font-semibold"
                  />
                </div>
                <div className="pt-2 flex justify-end gap-2">
                  <button
                    type="button"
                    onClick={() => setActiveTab('dashboard')}
                    className="px-4 py-2 text-sm font-medium text-slate-700 border border-slate-300 rounded-lg cursor-pointer"
                  >
                    Cancel
                  </button>
                  <button
                    type="submit"
                    className="px-5 py-2 text-sm font-semibold bg-blue-700 hover:bg-blue-800 text-white rounded-lg cursor-pointer"
                  >
                    Submit Complaint
                  </button>
                </div>
              </form>
            </div>
          )}

          {activeTab === 'track' && (
            <div className="space-y-5">
              <div className="bg-white border border-slate-200 rounded-xl p-5">
                <h1 className="text-base font-bold text-slate-900 mb-3">Track Complaint by Reference ID</h1>
                <div className="flex flex-wrap gap-3">
                  <input
                    type="text"
                    value={trackInput}
                    onChange={(e) => setTrackInput(e.target.value)}
                    placeholder="CMP-2026-0001"
                    className="flex-1 min-w-[220px] px-3.5 py-2 text-sm font-mono-data border border-slate-300 rounded-lg"
                  />
                  <select
                    value={trackedComplaint?.trackingId ?? ''}
                    onChange={(e) => setTrackInput(e.target.value)}
                    className="px-3.5 py-2 text-sm border border-slate-300 rounded-lg bg-white"
                  >
                    <option value="">Quick select...</option>
                    {complaints.map((c) => (
                      <option key={c.id} value={c.trackingId}>
                        {c.trackingId} — {c.title.slice(0, 42)}
                      </option>
                    ))}
                  </select>
                </div>
              </div>

              {trackedComplaint ? (
                <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
                  <div className="lg:col-span-8 bg-white border border-slate-200 rounded-xl p-5 space-y-4">
                    <div className="flex items-start justify-between gap-3">
                      <div>
                        <div className="font-mono-data text-xs font-semibold text-blue-700">
                          {trackedComplaint.trackingId}
                        </div>
                        <h2 className="text-lg font-bold text-slate-900 mt-1">{trackedComplaint.title}</h2>
                      </div>
                      <span className={`text-sm font-bold ${STATUS_COLOR[trackedComplaint.status]}`}>
                        {trackedComplaint.status}
                      </span>
                    </div>
                    <p className="text-sm text-slate-600 leading-relaxed">{trackedComplaint.description}</p>
                    {trackedComplaint.resolutionRemarks && (
                      <div className="p-3.5 rounded-lg bg-blue-50 border border-blue-200 text-sm text-slate-800">
                        <div className="text-xs font-bold text-blue-800 mb-1">Officer / Admin Remarks</div>
                        {trackedComplaint.resolutionRemarks}
                      </div>
                    )}
                    <div className="border-t border-slate-200 pt-4">
                      <h3 className="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">
                        Status History Timeline
                      </h3>
                      <div className="space-y-3 border-l border-slate-200 pl-4 ml-1">
                        {trackedComplaint.history.map((h) => (
                          <div key={h.id} className="text-sm">
                            <div className="flex justify-between gap-2">
                              <span className="font-semibold text-slate-900">
                                {h.previousStatus ? `${h.previousStatus} -> ${h.newStatus}` : h.newStatus}
                              </span>
                              <span className="font-mono-data text-xs text-slate-500">{h.createdAt}</span>
                            </div>
                            <div className="text-xs text-slate-600 mt-0.5">{h.remarks}</div>
                            <div className="text-[11px] text-slate-400">
                              Updated by {h.updatedByName} ({h.updatedByRole})
                            </div>
                          </div>
                        ))}
                      </div>
                    </div>
                  </div>
                  <div className="lg:col-span-4 bg-white border border-slate-200 rounded-xl p-5 h-fit">
                    <h3 className="text-sm font-bold text-slate-900 mb-3">Assignment Summary</h3>
                    <dl className="space-y-2.5 text-xs">
                      <div className="flex justify-between">
                        <dt className="text-slate-500">Department</dt>
                        <dd className="font-semibold text-slate-900">
                          {departments.find((d) => d.id === trackedComplaint.departmentId)?.name ?? 'Pending'}
                        </dd>
                      </div>
                      <div className="flex justify-between">
                        <dt className="text-slate-500">Assigned Officer</dt>
                        <dd className="font-semibold text-slate-900">
                          {staff.find((s) => s.id === trackedComplaint.assignedStaffId)?.fullName ?? 'Pending'}
                        </dd>
                      </div>
                      <div className="flex justify-between">
                        <dt className="text-slate-500">Priority</dt>
                        <dd className={`font-semibold ${PRIORITY_COLOR[trackedComplaint.priority]}`}>
                          {trackedComplaint.priority}
                        </dd>
                      </div>
                      <div className="flex justify-between">
                        <dt className="text-slate-500">Attachment</dt>
                        <dd className="font-mono-data text-slate-700">{trackedComplaint.attachmentName ?? 'None'}</dd>
                      </div>
                    </dl>
                  </div>
                </div>
              ) : (
                <div className="bg-white border border-slate-200 rounded-xl p-6 text-sm text-slate-500">
                  No complaint matches tracking ID <span className="font-mono-data font-semibold">{trackInput}</span>.
                </div>
              )}
            </div>
          )}

          {activeTab === 'departments' && (
            <div className="space-y-5">
              <div className="bg-white border border-slate-200 rounded-xl p-5">
                <h1 className="text-base font-bold text-slate-900 mb-3">Add Department</h1>
                <form
                  onSubmit={(e) => {
                    e.preventDefault();
                    if (!newDeptName.trim() || !newDeptCode.trim()) return;
                    setDepartments((prev) => [
                      ...prev,
                      {
                        id: Date.now(),
                        name: newDeptName.trim(),
                        code: newDeptCode.trim().toUpperCase(),
                        description: 'Custom organizational unit',
                        headEmail: `${newDeptCode.trim().toLowerCase()}.head@portal.edu`,
                        status: 'active',
                      },
                    ]);
                    setNewDeptName('');
                    setNewDeptCode('');
                    showToast('Department added.');
                  }}
                  className="flex flex-wrap gap-3"
                >
                  <input
                    type="text"
                    value={newDeptName}
                    onChange={(e) => setNewDeptName(e.target.value)}
                    placeholder="Department Name"
                    className="flex-1 min-w-[200px] px-3 py-2 text-sm border border-slate-300 rounded-lg"
                    required
                  />
                  <input
                    type="text"
                    value={newDeptCode}
                    onChange={(e) => setNewDeptCode(e.target.value)}
                    placeholder="Code (e.g. LIB)"
                    className="w-40 px-3 py-2 text-sm border border-slate-300 rounded-lg"
                    required
                  />
                  <button
                    type="submit"
                    className="px-4 py-2 text-sm font-semibold bg-blue-700 text-white rounded-lg hover:bg-blue-800 cursor-pointer"
                  >
                    Create Department
                  </button>
                </form>
              </div>

              <div className="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <table className="w-full text-left border-collapse text-sm">
                  <thead>
                    <tr className="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500">
                      <th className="py-3 px-4">Code</th>
                      <th className="py-3 px-4">Department</th>
                      <th className="py-3 px-4">Head Email</th>
                      <th className="py-3 px-4 text-right">Cases</th>
                      <th className="py-3 px-4 text-right">Action</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-100">
                    {departments.map((d) => {
                      const caseCount = complaints.filter((c) => c.departmentId === d.id).length;
                      return (
                        <tr key={d.id}>
                          <td className="py-3 px-4 font-mono-data text-xs font-semibold">{d.code}</td>
                          <td className="py-3 px-4">
                            <div className="font-semibold text-slate-900">{d.name}</div>
                            <div className="text-xs text-slate-500">{d.description}</div>
                          </td>
                          <td className="py-3 px-4 text-xs text-slate-600">{d.headEmail}</td>
                          <td className="py-3 px-4 text-right font-mono-data font-semibold">{caseCount}</td>
                          <td className="py-3 px-4 text-right">
                            <button
                              type="button"
                              onClick={() => {
                                if (caseCount > 0) {
                                  showToast('Cannot delete department while complaints are linked.');
                                  return;
                                }
                                setDepartments((prev) => prev.filter((item) => item.id !== d.id));
                                showToast('Department deleted.');
                              }}
                              className="text-xs font-semibold text-red-600 hover:underline cursor-pointer"
                            >
                              Delete
                            </button>
                          </td>
                        </tr>
                      );
                    })}
                  </tbody>
                </table>
              </div>
            </div>
          )}

          {activeTab === 'staff' && (
            <div className="bg-white border border-slate-200 rounded-xl overflow-hidden">
              <div className="px-5 py-4 border-b border-slate-200">
                <h1 className="text-base font-bold text-slate-900">Staff Officers &amp; Workload</h1>
              </div>
              <table className="w-full text-left border-collapse text-sm">
                <thead>
                  <tr className="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500">
                    <th className="py-3 px-4">Officer</th>
                    <th className="py-3 px-4">Department</th>
                    <th className="py-3 px-4">Designation</th>
                    <th className="py-3 px-4 text-right">Assigned</th>
                    <th className="py-3 px-4 text-right">Resolved</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {staff.map((s) => (
                    <tr key={s.id}>
                      <td className="py-3 px-4">
                        <div className="font-semibold text-slate-900">{s.fullName}</div>
                        <div className="text-xs text-slate-500">{s.email}</div>
                      </td>
                      <td className="py-3 px-4 text-xs text-slate-700">
                        {departments.find((d) => d.id === s.departmentId)?.name ?? 'Unassigned'}
                      </td>
                      <td className="py-3 px-4 text-xs text-slate-600">{s.designation}</td>
                      <td className="py-3 px-4 text-right font-mono-data">
                        {complaints.filter((c) => c.assignedStaffId === s.id).length}
                      </td>
                      <td className="py-3 px-4 text-right font-mono-data text-emerald-700 font-semibold">
                        {complaints.filter((c) => c.assignedStaffId === s.id && c.status === 'Resolved').length}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}

          {activeTab === 'users' && (
            <div className="bg-white border border-slate-200 rounded-xl overflow-hidden">
              <div className="px-5 py-4 border-b border-slate-200">
                <h1 className="text-base font-bold text-slate-900">Registered Citizens &amp; Students</h1>
              </div>
              <table className="w-full text-left border-collapse text-sm">
                <thead>
                  <tr className="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500">
                    <th className="py-3 px-4">Citizen</th>
                    <th className="py-3 px-4">Phone &amp; Address</th>
                    <th className="py-3 px-4 text-right">Submissions</th>
                    <th className="py-3 px-4">Status</th>
                    <th className="py-3 px-4 text-right">Action</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {users.map((u) => (
                    <tr key={u.id}>
                      <td className="py-3 px-4">
                        <div className="font-semibold text-slate-900">{u.fullName}</div>
                        <div className="text-xs text-slate-500">{u.email}</div>
                      </td>
                      <td className="py-3 px-4 text-xs text-slate-600">
                        <div>{u.phone}</div>
                        <div className="text-slate-400">{u.address}</div>
                      </td>
                      <td className="py-3 px-4 text-right font-mono-data font-semibold">
                        {complaints.filter((c) => c.userId === u.id).length}
                      </td>
                      <td className={`py-3 px-4 text-xs font-semibold capitalize ${u.status === 'active' ? 'text-emerald-700' : 'text-red-700'}`}>
                        {u.status}
                      </td>
                      <td className="py-3 px-4 text-right">
                        <button
                          type="button"
                          onClick={() => {
                            setUsers((prev) =>
                              prev.map((item) =>
                                item.id === u.id
                                  ? { ...item, status: item.status === 'active' ? 'suspended' : 'active' }
                                  : item
                              )
                            );
                            showToast(`Updated status for ${u.fullName}.`);
                          }}
                          className="text-xs font-semibold text-blue-700 hover:underline cursor-pointer"
                        >
                          {u.status === 'active' ? 'Suspend' : 'Activate'}
                        </button>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}

          {activeTab === 'categories' && (
            <div className="space-y-5">
              <div className="bg-white border border-slate-200 rounded-xl p-5">
                <h1 className="text-base font-bold text-slate-900 mb-3">Add Complaint Category</h1>
                <form
                  onSubmit={(e) => {
                    e.preventDefault();
                    if (!newCatName.trim()) return;
                    setCategories((prev) => [
                      ...prev,
                      { id: Date.now(), name: newCatName.trim(), description: 'Custom category', slaHours: 48, status: 'active' },
                    ]);
                    setNewCatName('');
                    showToast('Category added.');
                  }}
                  className="flex gap-3"
                >
                  <input
                    type="text"
                    value={newCatName}
                    onChange={(e) => setNewCatName(e.target.value)}
                    placeholder="Category name..."
                    className="flex-1 px-3 py-2 text-sm border border-slate-300 rounded-lg"
                    required
                  />
                  <button type="submit" className="px-4 py-2 text-sm font-semibold bg-blue-700 text-white rounded-lg cursor-pointer">
                    Add Category
                  </button>
                </form>
              </div>
              <div className="bg-white border border-slate-200 rounded-xl overflow-hidden">
                <table className="w-full text-left border-collapse text-sm">
                  <thead>
                    <tr className="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-500">
                      <th className="py-3 px-4">Category</th>
                      <th className="py-3 px-4">Description</th>
                      <th className="py-3 px-4 text-right">Target SLA</th>
                      <th className="py-3 px-4 text-right">Cases</th>
                    </tr>
                  </thead>
                  <tbody className="divide-y divide-slate-100">
                    {categories.map((cat) => (
                      <tr key={cat.id}>
                        <td className="py-3 px-4 font-semibold text-slate-900">{cat.name}</td>
                        <td className="py-3 px-4 text-xs text-slate-500">{cat.description}</td>
                        <td className="py-3 px-4 text-right font-mono-data text-xs">{cat.slaHours}h</td>
                        <td className="py-3 px-4 text-right font-mono-data font-semibold">
                          {complaints.filter((c) => c.categoryId === cat.id).length}
                        </td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </div>
          )}

          {activeTab === 'reports' && (
            <div className="space-y-6">
              <div className="bg-white border border-slate-200 rounded-xl p-5 flex flex-wrap items-center justify-between gap-4">
                <div>
                  <h1 className="text-lg font-bold text-slate-900">Reports &amp; Resolution Analytics</h1>
                  <p className="text-sm text-slate-500">
                    Resolution rate: <span className="font-mono-data font-bold text-slate-900">{resolvedRate}%</span> ·
                    Average resolution time: <span className="font-mono-data font-bold text-slate-900">54.2 hrs</span>
                  </p>
                </div>
                <button
                  type="button"
                  onClick={handleExportCsv}
                  className="inline-flex items-center gap-2 px-4 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold rounded-lg cursor-pointer"
                >
                  <Download className="w-4 h-4" />
                  Export CSV Report
                </button>
              </div>
              <AnalyticsCharts complaints={complaints} departments={departments} categories={categories} />
            </div>
          )}

          {activeTab === 'feedback' && (
            <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
              {role === 'user' && (
                <div className="lg:col-span-5 bg-white border border-slate-200 rounded-xl p-5 h-fit">
                  <h1 className="text-base font-bold text-slate-900 mb-3">Rate Resolved Complaint</h1>
                  <form onSubmit={handleSubmitFeedback} className="space-y-4">
                    <div>
                      <label className="block text-xs font-semibold text-slate-700 mb-1">Resolved Complaint</label>
                      <select
                        value={fbComplaintId}
                        onChange={(e) => setFbComplaintId(Number(e.target.value))}
                        className="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white"
                      >
                        {complaints
                          .filter((c) => c.status === 'Resolved')
                          .map((c) => (
                            <option key={c.id} value={c.id}>
                              {c.trackingId} — {c.title.slice(0, 38)}
                            </option>
                          ))}
                      </select>
                    </div>
                    <div>
                      <label className="block text-xs font-semibold text-slate-700 mb-1">Star Rating</label>
                      <div className="flex gap-2">
                        {[1, 2, 3, 4, 5].map((r) => (
                          <button
                            key={r}
                            type="button"
                            onClick={() => setFbRating(r)}
                            className={`px-3 py-1.5 rounded-lg border text-xs font-semibold cursor-pointer ${
                              fbRating === r ? 'bg-amber-50 border-amber-400 text-amber-800' : 'border-slate-200 text-slate-600'
                            }`}
                          >
                            {r} ★
                          </button>
                        ))}
                      </div>
                    </div>
                    <div>
                      <label className="block text-xs font-semibold text-slate-700 mb-1">Review</label>
                      <textarea
                        rows={3}
                        value={fbMessage}
                        onChange={(e) => setFbMessage(e.target.value)}
                        placeholder="Share how well your grievance was resolved..."
                        className="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg"
                        required
                      />
                    </div>
                    <button type="submit" className="w-full py-2 bg-blue-700 text-white text-sm font-semibold rounded-lg cursor-pointer">
                      Submit Feedback
                    </button>
                  </form>
                </div>
              )}

              <div className={`${role === 'user' ? 'lg:col-span-7' : 'lg:col-span-12'} bg-white border border-slate-200 rounded-xl overflow-hidden`}>
                <div className="px-5 py-4 border-b border-slate-200">
                  <h2 className="text-base font-bold text-slate-900">Submitted Resolution Feedback ({feedback.length})</h2>
                </div>
                <div className="divide-y divide-slate-100">
                  {feedback.map((fb) => {
                    const comp = complaints.find((c) => c.id === fb.complaintId);
                    const citizen = users.find((u) => u.id === fb.userId);
                    return (
                      <div key={fb.id} className="p-4">
                        <div className="flex items-center justify-between gap-2 mb-1">
                          <span className="font-mono-data text-xs font-semibold text-blue-700">
                            {comp?.trackingId} · {citizen?.fullName}
                          </span>
                          <span className="text-amber-500 text-sm">
                            {'★'.repeat(fb.rating)}
                            <span className="text-slate-300">{'★'.repeat(5 - fb.rating)}</span>
                          </span>
                        </div>
                        <div className="text-sm font-semibold text-slate-900">{comp?.title}</div>
                        <p className="text-xs text-slate-600 mt-1">{fb.message}</p>
                        <div className="text-[11px] text-slate-400 mt-1 font-mono-data">{fb.createdAt}</div>
                      </div>
                    );
                  })}
                </div>
              </div>
            </div>
          )}

          {activeTab === 'notifications' && (
            <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
              <div className={`${role === 'admin' ? 'lg:col-span-6' : 'lg:col-span-12'} bg-white border border-slate-200 rounded-xl overflow-hidden`}>
                <div className="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
                  <h1 className="text-base font-bold text-slate-900">Notifications ({unreadCount} unread)</h1>
                  <button
                    type="button"
                    onClick={() => {
                      setNotifications((prev) =>
                        prev.map((n) =>
                          n.recipientRole === role && n.recipientId === currentActorId ? { ...n, isRead: true } : n
                        )
                      );
                      showToast('All notifications marked as read.');
                    }}
                    className="text-xs font-semibold text-blue-700 hover:underline cursor-pointer"
                  >
                    Mark all read
                  </button>
                </div>
                <div className="divide-y divide-slate-100">
                  {roleNotifications.map((n) => (
                    <div key={n.id} className={`p-4 ${!n.isRead ? 'bg-blue-50/50' : ''}`}>
                      <div className="flex justify-between items-start gap-2">
                        <div className="text-sm font-semibold text-slate-900">{n.title}</div>
                        <span className="text-[11px] font-mono-data text-slate-400">{n.createdAt}</span>
                      </div>
                      <p className="text-xs text-slate-600 mt-1">{n.message}</p>
                    </div>
                  ))}
                </div>
              </div>

              {role === 'admin' && (
                <div className="lg:col-span-6 bg-white border border-slate-200 rounded-xl overflow-hidden">
                  <div className="px-5 py-4 border-b border-slate-200">
                    <h2 className="text-base font-bold text-slate-900">System Activity Logs</h2>
                  </div>
                  <div className="divide-y divide-slate-100">
                    {logs.map((l) => (
                      <div key={l.id} className="p-3.5 text-xs flex justify-between items-start gap-3">
                        <div>
                          <div className="font-semibold text-slate-900">
                            {l.actorName} <span className="font-normal text-slate-500">({l.actorRole})</span>
                          </div>
                          <div className="text-slate-600 mt-0.5">
                            <span className="font-mono-data text-blue-700">{l.action}</span> — {l.details}
                          </div>
                        </div>
                        <span className="font-mono-data text-slate-400 shrink-0">{l.createdAt}</span>
                      </div>
                    ))}
                  </div>
                </div>
              )}
            </div>
          )}
        </main>
      </div>

      {/* Complaint Review / Assignment Modal */}
      {selectedComplaint && (
        <ComplaintActionModal
          complaint={selectedComplaint}
          role={role}
          departments={departments}
          staff={staff}
          users={users}
          onClose={() => setSelectedComplaintId(null)}
          onSave={(updates) => handleUpdateComplaint(selectedComplaint.id, updates)}
        />
      )}
    </div>
  );
}

interface ModalProps {
  complaint: Complaint;
  role: Role;
  departments: Department[];
  staff: StaffMember[];
  users: CitizenUser[];
  onClose: () => void;
  onSave: (updates: {
    departmentId?: number | null;
    assignedStaffId?: number | null;
    status: ComplaintStatus;
    remarks: string;
  }) => void;
}

const ComplaintActionModal: React.FC<ModalProps> = ({
  complaint,
  role,
  departments,
  staff,
  users,
  onClose,
  onSave,
}) => {
  const [deptId, setDeptId] = useState<number>(complaint.departmentId ?? 0);
  const [staffId, setStaffId] = useState<number>(complaint.assignedStaffId ?? 0);
  const [status, setStatus] = useState<ComplaintStatus>(complaint.status);
  const [remarks, setRemarks] = useState<string>(complaint.resolutionRemarks ?? '');

  return (
    <div className="fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
      <div className="bg-white border border-slate-200 rounded-xl w-full max-w-2xl max-h-[90vh] overflow-y-auto shadow-lg">
        <div className="px-5 py-4 border-b border-slate-200 flex items-center justify-between">
          <div>
            <div className="font-mono-data text-xs font-semibold text-blue-700">{complaint.trackingId}</div>
            <h2 className="text-base font-bold text-slate-900">{complaint.title}</h2>
          </div>
          <button type="button" onClick={onClose} className="text-slate-400 hover:text-slate-700 cursor-pointer">
            <X className="w-5 h-5" />
          </button>
        </div>

        <div className="p-5 space-y-4">
          <div className="text-xs text-slate-500">
            Submitted by <strong className="text-slate-800">{users.find((u) => u.id === complaint.userId)?.fullName}</strong> ·{' '}
            <span className="font-mono-data">{complaint.createdAt}</span>
            {complaint.attachmentName ? ` · Attachment: ${complaint.attachmentName}` : ''}
          </div>
          <p className="text-sm text-slate-700 leading-relaxed bg-slate-50 p-3.5 rounded-lg border border-slate-200">
            {complaint.description}
          </p>

          {role !== 'user' && (
            <form
              onSubmit={(e) => {
                e.preventDefault();
                onSave({
                  departmentId: role === 'admin' ? (deptId > 0 ? deptId : null) : undefined,
                  assignedStaffId: role === 'admin' ? (staffId > 0 ? staffId : null) : undefined,
                  status,
                  remarks,
                });
              }}
              className="space-y-3 border-t border-slate-200 pt-4"
            >
              {role === 'admin' && (
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div>
                    <label className="block text-xs font-semibold text-slate-700 mb-1">Assign Department</label>
                    <select
                      value={deptId}
                      onChange={(e) => setDeptId(Number(e.target.value))}
                      className="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white"
                    >
                      <option value={0}>Unassigned</option>
                      {departments.map((d) => (
                        <option key={d.id} value={d.id}>
                          {d.name}
                        </option>
                      ))}
                    </select>
                  </div>
                  <div>
                    <label className="block text-xs font-semibold text-slate-700 mb-1">Assign Staff Officer</label>
                    <select
                      value={staffId}
                      onChange={(e) => setStaffId(Number(e.target.value))}
                      className="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white"
                    >
                      <option value={0}>Unassigned</option>
                      {staff.map((s) => (
                        <option key={s.id} value={s.id}>
                          {s.fullName}
                        </option>
                      ))}
                    </select>
                  </div>
                </div>
              )}

              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                <select
                  value={status}
                  onChange={(e) => setStatus(e.target.value as ComplaintStatus)}
                  className="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg bg-white"
                >
                  <option value="Pending">Pending</option>
                  <option value="In Progress">In Progress</option>
                  <option value="Resolved">Resolved</option>
                  <option value="Rejected">Rejected</option>
                </select>
              </div>

              <div>
                <label className="block text-xs font-semibold text-slate-700 mb-1">Remarks / Resolution Notes</label>
                <textarea
                  rows={3}
                  value={remarks}
                  onChange={(e) => setRemarks(e.target.value)}
                  className="w-full px-3 py-2 text-sm border border-slate-300 rounded-lg"
                  placeholder="Enter investigation notes or official resolution..."
                />
              </div>

              <div className="flex justify-end gap-2 pt-2">
                <button type="button" onClick={onClose} className="px-4 py-2 text-sm border border-slate-300 rounded-lg cursor-pointer">
                  Close
                </button>
                <button type="submit" className="px-4 py-2 text-sm font-semibold bg-blue-700 text-white rounded-lg cursor-pointer">
                  Save Changes
                </button>
              </div>
            </form>
          )}
        </div>
      </div>
    </div>
  );
};
