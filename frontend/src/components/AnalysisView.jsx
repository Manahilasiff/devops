"use client";

import { useEffect, useState } from "react";
import { getAnalysis } from "@/lib/api";
import ResultView from "./ResultView";
import { ErrorBox, PageHeader, Spinner } from "./ui";

export default function AnalysisView({ id }) {
  const [analysis, setAnalysis] = useState(null);
  const [error, setError] = useState("");

  useEffect(() => {
    getAnalysis(id).then(setAnalysis).catch((e) => setError(e.message));
  }, [id]);

  return (
    <div>
      <PageHeader title="Analysis result" />
      <ErrorBox message={error} />
      {!analysis && !error && <Spinner />}
      {analysis && <ResultView analysis={analysis} />}
    </div>
  );
}
