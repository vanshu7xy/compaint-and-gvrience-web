import React, { useMemo, useState } from 'react';
import { Check, Copy, Download, FileCode2, FolderOpen, Terminal } from 'lucide-react';
import { buildZipBlob } from '../utils/zipBuilder';

const rawFiles = import.meta.glob('/complaint-management-system/**/*.{php,sql,css,js,md}', {
  query: '?raw',
  import: 'default',
  eager: true,
}) as Record<string, string>;

const HTACCESS_CONTENT = `# Prevent execution of uploaded scripts inside /uploads
Options -Indexes -ExecCGI
<FilesMatch "\\.(php|phtml|php3|php4|php5|php7|phps|cgi|pl|py|sh)$">
    Require all denied
</FilesMatch>
`;

export const SourceExplorer: React.FC = () => {
  const files = useMemo(() => {
    const map: Record<string, string> = {};
    for (const [fullPath, content] of Object.entries(rawFiles)) {
      const clean = fullPath.replace(/^\/complaint-management-system\//, '');
      map[clean] = content;
    }
    map['uploads/.htaccess'] = HTACCESS_CONTENT;
    return Object.keys(map)
      .sort()
      .map((path) => ({ path, content: map[path] }));
  }, []);

  const [selectedPath, setSelectedPath] = useState<string>(() =>
    files.find((f) => f.path === 'database/database.sql')?.path ?? files[0]?.path ?? ''
  );
  const [copied, setCopied] = useState(false);

  const selectedFile = files.find((f) => f.path === selectedPath) ?? files[0];

  const handleCopy = async () => {
    if (!selectedFile) return;
    await navigator.clipboard.writeText(selectedFile.content);
    setCopied(true);
    setTimeout(() => setCopied(false), 1800);
  };

  const handleDownloadZip = () => {
    const entries = files.map((f) => ({
      path: `complaint-management-system/${f.path}`,
      content: f.content,
    }));
    const blob = buildZipBlob(entries);
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'complaint-management-system-xampp.zip';
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
  };

  return (
    <div className="space-y-6">
      <div className="bg-white border border-slate-200 rounded-xl p-5 flex flex-wrap items-center justify-between gap-4">
        <div>
          <h2 className="text-lg font-bold text-slate-900">Core PHP &amp; MySQL XAMPP Project Package</h2>
          <p className="text-sm text-slate-500 mt-1">
            {files.length} production files generated inside <code className="font-mono-data text-xs bg-slate-100 px-1.5 py-0.5 rounded">/complaint-management-system/</code> with PDO prepared statements, CSRF protection, and <code className="font-mono-data text-xs bg-slate-100 px-1.5 py-0.5 rounded">database.sql</code>.
          </p>
        </div>
        <button
          type="button"
          onClick={handleDownloadZip}
          className="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-700 hover:bg-blue-800 text-white text-sm font-semibold rounded-lg transition-colors whitespace-nowrap shrink-0 cursor-pointer"
        >
          <Download className="w-4 h-4" />
          Download XAMPP Project (.zip)
        </button>
      </div>

      <div className="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div className="lg:col-span-4 bg-white border border-slate-200 rounded-xl overflow-hidden flex flex-col max-h-[640px]">
          <div className="px-4 py-3 border-b border-slate-200 bg-slate-50 flex items-center gap-2">
            <FolderOpen className="w-4 h-4 text-blue-700" />
            <span className="text-xs font-bold text-slate-700 tracking-wide">PROJECT FILES ({files.length})</span>
          </div>
          <div className="overflow-y-auto divide-y divide-slate-100 p-2">
            {files.map((file) => {
              const active = file.path === selectedPath;
              return (
                <button
                  key={file.path}
                  type="button"
                  onClick={() => setSelectedPath(file.path)}
                  className={`w-full text-left px-3 py-2 rounded-lg text-xs font-mono-data flex items-center gap-2 transition-colors cursor-pointer ${
                    active ? 'bg-blue-50 text-blue-800 font-semibold' : 'text-slate-700 hover:bg-slate-50'
                  }`}
                >
                  <FileCode2 className="w-3.5 h-3.5 shrink-0 opacity-70" />
                  <span className="truncate">{file.path}</span>
                </button>
              );
            })}
          </div>
        </div>

        <div className="lg:col-span-8 bg-slate-900 border border-slate-800 rounded-xl overflow-hidden flex flex-col max-h-[640px]">
          <div className="px-4 py-3 border-b border-slate-800 flex items-center justify-between gap-4">
            <div className="flex items-center gap-2 text-slate-200 text-xs font-mono-data truncate">
              <Terminal className="w-4 h-4 text-blue-400 shrink-0" />
              <span className="truncate">complaint-management-system/{selectedFile?.path}</span>
            </div>
            <button
              type="button"
              onClick={handleCopy}
              className="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-medium transition-colors whitespace-nowrap shrink-0 cursor-pointer"
            >
              {copied ? <Check className="w-3.5 h-3.5 text-emerald-400" /> : <Copy className="w-3.5 h-3.5" />}
              {copied ? 'Copied' : 'Copy'}
            </button>
          </div>
          <pre className="p-4 text-xs font-mono-data text-slate-200 overflow-auto leading-relaxed flex-1">
            <code>{selectedFile?.content ?? ''}</code>
          </pre>
        </div>
      </div>

      <div className="bg-white border border-slate-200 rounded-xl p-5">
        <h3 className="text-sm font-bold text-slate-900 mb-3">Local XAMPP Deployment Steps</h3>
        <ol className="grid grid-cols-1 md:grid-cols-4 gap-4 text-xs text-slate-600">
          <li className="p-3 rounded-lg bg-slate-50 border border-slate-200">
            <div className="font-bold text-slate-900 mb-1">1. Extract to htdocs</div>
            Place <code className="font-mono-data">complaint-management-system</code> inside <code className="font-mono-data">C:\xampp\htdocs\</code>.
          </li>
          <li className="p-3 rounded-lg bg-slate-50 border border-slate-200">
            <div className="font-bold text-slate-900 mb-1">2. Start Services</div>
            Launch Apache &amp; MySQL from the XAMPP Control Panel.
          </li>
          <li className="p-3 rounded-lg bg-slate-50 border border-slate-200">
            <div className="font-bold text-slate-900 mb-1">3. Import database.sql</div>
            Open <code className="font-mono-data">localhost/phpmyadmin</code> and import <code className="font-mono-data">database/database.sql</code>.
          </li>
          <li className="p-3 rounded-lg bg-slate-50 border border-slate-200">
            <div className="font-bold text-slate-900 mb-1">4. Open Portal</div>
            Visit <code className="font-mono-data">localhost/complaint-management-system</code>. Demo password: <code className="font-mono-data">password</code>.
          </li>
        </ol>
      </div>
    </div>
  );
};
