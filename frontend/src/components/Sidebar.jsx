"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { FileText, History as HistoryIcon, LayoutDashboard, Shield, Upload } from "lucide-react";

const NAV = [
  { href: "/", label: "Dashboard", icon: LayoutDashboard, match: (p) => p === "/" },
  { href: "/analyze", label: "Analyze", icon: Upload, match: (p) => p === "/analyze" },
  { href: "/history", label: "History", icon: HistoryIcon, match: (p) => p === "/history" || p.startsWith("/analysis/") },
  { href: "/report", label: "Report", icon: FileText, match: (p) => p.startsWith("/report") },
];

export default function Sidebar() {
  const pathname = usePathname();
  return (
    <aside className="no-print border-b border-white/5 bg-[#0a1022] md:sticky md:top-0 md:h-screen md:w-60 md:shrink-0 md:border-b-0 md:border-r">
      <div className="flex items-center gap-3 px-5 py-5">
        <span className="accent-gradient rounded-xl p-2 text-white">
          <Shield size={20} />
        </span>
        <div>
          <div className="text-sm font-semibold text-white">IoT Intrusion Detection</div>
          <div className="text-xs text-slate-500">CIC-IoT-2023</div>
        </div>
      </div>
      <nav className="flex gap-1 overflow-x-auto px-3 pb-3 md:flex-col md:pb-0">
        {NAV.map(({ href, label, icon: Icon, match }) => (
          <Link
            key={href}
            href={href}
            className={`flex items-center gap-3 whitespace-nowrap rounded-xl px-3 py-2 text-sm transition ${
              match(pathname) ? "bg-white/10 text-white" : "text-slate-400 hover:bg-white/5 hover:text-slate-200"
            }`}
          >
            <Icon size={18} /> {label}
          </Link>
        ))}
      </nav>
    </aside>
  );
}
