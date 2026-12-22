# Excel Generator (REDCap external module) — v0.1.0, draft

Fills an Excel template with one record's data, like the DOCX Generator does for Word.

**Status: draft, not yet tested inside REDCap.** The template-filling code (`XlsxFiller.php`)
has been tested on its own. The REDCap side (`XlsxGenerator.php`, `generate.php`) needs testing
on a development REDCap server and review by your REDCap administrators before production use.

## Making a template
1. In Excel, type field names in curly braces in any cell, e.g. `{ptfnamescp}`, alone or inside
   other text ("Patient: {ptfnamescp} {ptlnamescp}"). Works on every sheet.
2. Choice fields (radio, dropdown, yes/no) print their labels. Checkbox fields print the checked
   options joined with commas.
3. A blank field prints nothing. A name that is not a field in the project is left as typed.
4. Line breaks in a value are kept; turn on Wrap Text for that cell to see them.

## What it does not do (yet)
- Filled values are text, even numbers and dates, so Excel formulas won't calculate with them.
- Placeholders inside formulas, headers/footers, charts or text boxes are not filled.
- No conditional sections or repeated rows (one row per record, etc.).
- Classic (non-longitudinal) projects; in longitudinal projects the first non-empty value is used.

## Installing (REDCap administrator)
1. Copy the folder `xlsx_generator_v0.1.0` into REDCap's `modules/` directory.
2. Control Center > External Modules > enable "Excel Generator".
3. In the project: External Modules > enable > Configure > upload the .xlsx template.
4. A "Generate Excel" link appears in the project's left menu.

## Who can use it
Users need data export rights for at least one instrument. Users in a Data Access Group
only see their group's records. Each download is written to the module's log.

## Files
- `config.json` — module name, settings (template upload), menu link
- `XlsxGenerator.php` — reads user rights, record list and record values from REDCap
- `XlsxFiller.php` — fills placeholders in the .xlsx (no REDCap code; testable alone)
- `generate.php` — the page behind the menu link: record list, then the download
