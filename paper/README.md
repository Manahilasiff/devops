# Paper

`main.tex` uses the official IEEEtran class in journal mode. The class and bibliography style files are in this folder.

**Overleaf:** New Project, Upload Project, and choose a zip of this folder. Press Recompile.

**Docker**, from the project root in PowerShell:

```powershell
docker run --rm -v "${PWD}/paper:/work" -w /work texlive/texlive:latest-small latexmk -pdf main.tex
```

Before submission, search `main.tex` for `TODO`: the author's affiliation, and the EC2 details once the server has been tested. If the instructor names a different journal, change the document class and the bibliography style to that journal's template.
