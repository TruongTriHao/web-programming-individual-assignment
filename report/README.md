# Fitness Center Project Report

## Files

- `final-report.tex` is the new report source; the supplied `report.tex` and class files remain unchanged.
- `diagrams/*.puml` are the PlantUML sources for every report diagram.
- `figures/*.png` are the rendered diagrams; `figures/screenshots/` contains actual captures from the local application.
- `build/final-report.pdf` is a Tectonic-generated preview; inspect it before submission.
- `REPORT_REVIEW_NOTES.md` lists user details, evidence, and limitations to review before submission.

## Build the PDF

Run the commands from this directory with a LaTeX distribution that includes the packages used by `hcmut-report.cls`, `codespace.sty`, and `final-report.tex`:

```powershell
pdflatex -shell-escape -interaction=nonstopmode -halt-on-error final-report.tex
bibtex final-report
pdflatex -shell-escape -interaction=nonstopmode -halt-on-error final-report.tex
pdflatex -shell-escape -interaction=nonstopmode -halt-on-error final-report.tex
```

The report uses a citation and the `codespace` template package, so run BibTeX after the first pass and rerun PDFLaTeX to resolve the bibliography, table of contents, and cross-references.

Tectonic 0.17.0 generated the included PDF with `tectonic -o build final-report.tex`. The report passes the `draft` option to the template's `minted` package because it contains no code listings; this avoids requiring shell escape for the Tectonic build.

## Regenerate PlantUML images

Install Java and PlantUML, then run from this directory:

```powershell
Push-Location diagrams
java -jar C:\path\to\plantuml.jar -tpng -o ..\figures *.puml
Pop-Location
```

PlantUML is used for all report diagrams. The application source code is not required to rebuild the report.
