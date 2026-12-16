import React from 'react';
import { Category, Complaint, Department } from '../data/mockPortalData';

interface AnalyticsChartsProps {
  complaints: Complaint[];
  departments: Department[];
  categories: Category[];
}

export const AnalyticsCharts: React.FC<AnalyticsChartsProps> = ({
  complaints,
  departments,
  categories,
}) => {
  const deptCounts = departments.map((d) => ({
    label: d.code,
    fullName: d.name,
    count: complaints.filter((c) => c.departmentId === d.id).length,
  }));
  const maxDept = Math.max(1, ...deptCounts.map((d) => d.count));

  const statusCounts = {
    Pending: complaints.filter((c) => c.status === 'Pending').length,
    'In Progress': complaints.filter((c) => c.status === 'In Progress').length,
    Resolved: complaints.filter((c) => c.status === 'Resolved').length,
    Rejected: complaints.filter((c) => c.status === 'Rejected').length,
  };
  const total = Math.max(1, complaints.length);

  const catCounts = categories.map((cat) => ({
    name: cat.name,
    count: complaints.filter((c) => c.categoryId === cat.id).length,
  }));

  return (
    <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
      <div className="lg:col-span-7 bg-white border border-slate-200 rounded-xl p-5">
        <div className="flex items-center justify-between mb-4">
          <h3 className="text-sm font-bold text-slate-900">Department-Wise Complaint Distribution</h3>
          <span className="text-xs text-slate-500 font-mono-data">{complaints.length} total</span>
        </div>
        <div className="space-y-3">
          {deptCounts.map((item) => {
            const pct = Math.round((item.count / maxDept) * 100);
            return (
              <div key={item.label} className="space-y-1">
                <div className="flex justify-between text-xs">
                  <span className="font-medium text-slate-700">{item.fullName}</span>
                  <span className="font-mono-data font-semibold text-slate-900">{item.count}</span>
                </div>
                <div className="h-2.5 bg-slate-100 rounded-full overflow-hidden">
                  <div
                    className="h-full bg-blue-700 rounded-full transition-all duration-300"
                    style={{ width: `${pct}%` }}
                  />
                </div>
              </div>
            );
          })}
        </div>
      </div>

      <div className="lg:col-span-5 bg-white border border-slate-200 rounded-xl p-5 flex flex-col justify-between">
        <div>
          <h3 className="text-sm font-bold text-slate-900 mb-4">Status Breakdown &amp; Category Mix</h3>
          <div className="grid grid-cols-2 gap-3 mb-5">
            <div className="p-3 rounded-lg bg-slate-50 border border-slate-200">
              <div className="text-xs text-amber-700 font-semibold">Pending</div>
              <div className="text-xl font-bold font-mono-data text-slate-900 mt-0.5">
                {statusCounts.Pending} <span className="text-xs font-normal text-slate-500">({Math.round((statusCounts.Pending / total) * 100)}%)</span>
              </div>
            </div>
            <div className="p-3 rounded-lg bg-slate-50 border border-slate-200">
              <div className="text-xs text-blue-700 font-semibold">In Progress</div>
              <div className="text-xl font-bold font-mono-data text-slate-900 mt-0.5">
                {statusCounts['In Progress']} <span className="text-xs font-normal text-slate-500">({Math.round((statusCounts['In Progress'] / total) * 100)}%)</span>
              </div>
            </div>
            <div className="p-3 rounded-lg bg-slate-50 border border-slate-200">
              <div className="text-xs text-emerald-700 font-semibold">Resolved</div>
              <div className="text-xl font-bold font-mono-data text-slate-900 mt-0.5">
                {statusCounts.Resolved} <span className="text-xs font-normal text-slate-500">({Math.round((statusCounts.Resolved / total) * 100)}%)</span>
              </div>
            </div>
            <div className="p-3 rounded-lg bg-slate-50 border border-slate-200">
              <div className="text-xs text-red-700 font-semibold">Rejected</div>
              <div className="text-xl font-bold font-mono-data text-slate-900 mt-0.5">
                {statusCounts.Rejected} <span className="text-xs font-normal text-slate-500">({Math.round((statusCounts.Rejected / total) * 100)}%)</span>
              </div>
            </div>
          </div>
        </div>

        <div className="border-t border-slate-200 pt-4">
          <div className="text-xs font-semibold text-slate-700 mb-2">Cases by Category</div>
          <div className="space-y-1.5">
            {catCounts.map((c) => (
              <div key={c.name} className="flex justify-between text-xs text-slate-600">
                <span className="truncate pr-3">{c.name}</span>
                <span className="font-mono-data font-semibold text-slate-900">{c.count}</span>
              </div>
            ))}
          </div>
        </div>
      </div>
    </div>
  );
};
