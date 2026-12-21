import Sidebar from "@/components/Sidebar";
import "./globals.css";

export const metadata = {
  title: "IoT Intrusion Detection",
  description: "Network intrusion detection and security recommendations on CIC-IoT-2023",
};

export default function RootLayout({ children }) {
  return (
    <html lang="en">
      <body>
        <div className="min-h-screen md:flex">
          <Sidebar />
          <main className="print-area mx-auto w-full max-w-7xl px-4 py-6 md:px-8 md:py-8">{children}</main>
        </div>
      </body>
    </html>
  );
}
