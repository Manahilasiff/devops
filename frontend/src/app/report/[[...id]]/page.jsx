import ReportView from "@/components/ReportView";

// /report shows the newest analysis, /report/<id> a chosen one.
export default async function Page({ params }) {
  const { id } = await params;
  return <ReportView id={id?.[0]} />;
}
