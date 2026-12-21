import AnalysisView from "@/components/AnalysisView";

export default async function Page({ params }) {
  const { id } = await params;
  return <AnalysisView key={id} id={id} />;
}
