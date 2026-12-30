# Changelog

### Changes asked for by the monitoring team

- **Seanca e dytë** is no longer offered as a case stage or a hearing type, in the staff panel and the monitor app. Cases and hearings that already have one keep it.
- The stage **Vendimi për aktakuzën** is now **Vendimi për aktakuzën (KHAKP)**.
- The accused's position reads **Pozita e mbajtur në kohën kur është akuzuar**.
- The sentence **requested by the prosecutor** is gone: it can no longer be entered, the ones already recorded are deleted (the deletion is in the audit log), and the dashboard, the prosecutor profile, the researcher export, the API and the importer show only the sentence the court imposed.
- Public portal: civil, commercial and administrative cases are described by their **lawsuit** (*Padia*: the type of dispute or the administrative body sued) instead of "Veprat penale – Vepra nuk është regjistruar"; the search also finds them by it. In the researcher charts by offence, these cases are counted as *Padi*.
- Charts by month no longer call February "March" on the 29th–31st of a month.

### Hearing reports

- The report editor has **ë** and **ç** buttons beside bold, italic and underline, for monitors writing a report and editors correcting it. Hold Shift for **Ë** and **Ç**.

### Design fixes across the platform

- Lists no longer show a yellow "0" on the filters button; it shows a number only when filters are on.
- Empty lists say *Nuk ka asgjë për të shfaqur* with an inbox icon, instead of "S'ka Regjistri i eksporteve" under a cross. Buttons and titles read *Krijo lëndë*, *Modifiko seancë* (no capital mid-sentence).
- **Roles** lists the roles under their names in the user's language (*Super administrator*, *Monitorues*…), without the "web" column. The five built-in roles can no longer be renamed or deleted there.
- Saving a role in the role editor no longer removes its document permissions (monitors could no longer upload afterwards). The editor lists them, and its custom permissions are in Albanian, English and Serbian.
- The case and hearing pages show only the workflow steps the record's status allows, also to a Super Admin, and keep the less frequent actions under **More**.
- Courts, criminal offences and researchers fit their tables: names on two lines instead of one word per line, departments one per line with *show more*.
- On a phone: the dashboard's upcoming hearings no longer run the case number into *Askush nuk e ndjek*, the dashboard filters and the period choice in **Period reports** fit the screen, and the monitor app lists upcoming hearings by case number without repeating the court.
- The calendar shows whole case numbers.
- Public portal: on a phone the first screen is the text and its two buttons, and report covers are shorter; the content pages and **Open data** list the other pages beside the text.
- Researchers: the dataset download buttons line up.

### Reference data for monitors

- Monitors now see **Reference data** in the menu: courts, branches, departments, divisions, prosecution offices, judges, prosecutors, criminal codes and offences, institutions, dispute types and the other lists. They can search and filter them and open a judge's or prosecutor's profile (its cases limited to their courts, without the statistics), but cannot change them. The list of monitors stays with editors and administrators; each monitor keeps **My profile**.
- The CSV template and the **Deactivate** action show only to the people who may import or edit a list.

### Translated headings on the case page

- The windows for adding or editing a party, a charge, a stage, a measure, a sentence or a document now carry a heading in the user's language (*Shto palë*, *Add party*, *Dodaj stranku*…) instead of the internal name ("Krijo Case Party").
- A case with no recorded changes says so under **History** in the user's language, instead of "S'ka activities".

### Legal time limits for civil, commercial and administrative cases

- Civil and commercial cases now have the time limits of the Law on Contested Procedure: the judgment within 15 days of the main hearing, the appeal sent to the second instance within 7 days, and — once a party files — whether the appeal (15 days), the revision (30 days) or the request for protection of legality (3 months) was filed in time.
- Administrative cases have those of the Law on Administrative Conflicts, for phases from 10 January 2025: the judgment delivered within 30 days, and whether the appeal was filed within 15 days.
- They show on the case under **Legal time limits**, on the **Path of the case**, in **Monitoring → Legal time limits** and on the dashboard, and the court's limits are notified and warned about like the criminal ones. A party's late filing is shown as *Filed late* and is never notified or counted against the judge.
- Two new civil stages: **Appeal and file sent to the second instance** and **Second-instance decision received by the parties**.
- Every limit now names its law: *Article 368 CPC*, *Article 153.1 LCP*, *Article 62(3) LAC*.

### Civil, commercial and administrative forms

- Civil, commercial and administrative cases now work like criminal ones: a short case form, the parties with their roles, a **Stages** timeline with dates and outcomes, and the **Path of the case** at the top of the case page.
- **Civil and commercial**: the case form asks for the dispute type (a list per kind of case), the basis of liability, the claim value, legal aid and mediation. Stages run from the lawsuit through the preparatory and main hearing, the decision (judgment or ruling, and its kind: partial, on admission, by default…), the appeal and the revision or protection of legality, to enforcement. The appeal decision records the second-instance court.
- **Administrative**: the case form asks for the respondent institution (a list; monitors can add a missing one) and the procedure before the administration: first-instance decision or silence, reasoned or not, received when, the remedy filed and the second-instance answer. Stages run from the lawsuit in court to the judgment, the appeal, the extraordinary remedy and the execution.
- **Parties**: plaintiffs and respondents (civil, commercial) or plaintiffs and requesters (administrative), each with a type (natural person, legal person, NGO, institution…) and how they were represented. Gender is asked only for persons.
- **Hearings** offer the answers that fit the kind of case: hearing types (preparatory, main hearing, decision announcement, second instance; first and further review for administrative cases), delay causes, postponement reasons, phone users and participants (plaintiff, respondent, their representatives…). Prosecutor and plea agreement appear only for criminal cases. The same applies in the monitor app, offline included.
- New reference lists: **Institutions** and **Dispute types**. The Administrative Court has its Administrative and Fiscal divisions.
- Existing data is moved automatically: filing dates and decisions become stages, plaintiff and respondent types and representation go to the parties, claim types become dispute types, respondent bodies become institutions. The legacy importer does the same.

### Two-factor sign-in switched off

- Nobody is asked for a 6-digit code at sign-in any more, in the staff panel, the monitor app or the researcher area. It can be turned back on with `MFA_ENABLED=true` (mandatory for staff, optional for researchers, as before); codes set up earlier are kept for that.

### Four kinds of case

- **New case** first asks which kind of case is being registered: **criminal**, **civil**, **administrative** or **commercial**. Each opens its own form: the criminal form is the one used until now (with its four types); the other three ask only for what belongs to them, and their type is set automatically.
- Each kind keeps its own autosaved draft; the choice shows which kind has an unfinished one.
- The case list has a tab for each kind, with the number of cases.
- "Economic" cases are now called **commercial** (Komerciale), as at the Commercial Court. Stored data, exports and the API are unchanged.
- A case's kind is fixed once it is registered; a criminal case can still move between the criminal types.
- Courts, departments and divisions belong to kinds of case: a criminal case cannot be registered at the Administrative Court, a civil case is offered the General Department and its Civil Division only, and so on. Which kinds a department or division hears can be changed in the reference data; a court's follows from its level. The same applies to the court of a hearing.
- The departments for economic and administrative matters, which no longer exist, are no longer offered for new cases; older cases keep them.

### Profiles of judges, prosecutors and monitors

- Clicking a judge, prosecutor or monitor in the reference data, or their name on a case or hearing page, opens a profile with their cases and hearings.
- **Judges and prosecutors** (statistics for editors, analysts and admins): judgments, decisions on indictments, appeals, sentences (requested vs imposed for prosecutors), how the hearings went, legal time limits, cases by type, and conviction rates by the accused's gender, nationality, employment status, economic condition, position and defence. Only approved, monitored cases count; shares based on fewer than 5 cases show as "<5".
- **Monitors**: courts, cases, hearings per month, reports written and missing, items sent back, coming hearings. Each monitor sees their own under **My profile**.
- Fixed: the language menu of the staff panel and the researcher area now offers Srpski, and reference lists show Serbian names when the interface is in Serbian.

### Error alerts and backup restore check

- When the platform runs into an error, the administrators get an e-mail (`ERROR_ALERT_EMAIL`) with the kind of error, where in the code and on which page — never personal data. The same error is sent at most once an hour. On by default in production.
- Once a month the newest backup is restored into a temporary database and checked (tables, users, and that names can be decrypted with the server's key); the administrators are e-mailed if it fails. Run it by hand with `php artisan backup:restore-check`.

### Serbian

- The whole platform is available in **Serbian** (Latin script): the staff panel, the monitor app, the researcher area, the public portal (`/sr/...`), notifications, documents and validation messages. Pick **Srpski** in the language menu or on the portal.
- Courts, branches, chambers, departments and divisions have their Serbian names (e.g. "Osnovni sud u Prištini", "Ogranak u Kosovu Polju").
- A check keeps the Albanian, English and Serbian texts in step: same keys and placeholders in all three.
- Existing installations: add `,sr` to `APP_SUPPORTED_LOCALES` in `.env` (new ones have it by default).

### Period reports for funders

- New page **Analytics → Period reports**: a monitoring report for a quarter, half year, year or chosen dates, optionally for one court or case type, as Word or PDF. It covers the cases and hearings monitored, breakdowns by court, type and offence, postponements and their reasons, punctuality, openness, recording and interpretation, court decisions and legal time limits, with a short method. Approved data only; numbers under 5 are hidden unless you turn that off. Every download is logged.

### Hearing reports as Word and PDF

- **Download** on a hearing report gives it as Word (to edit) or PDF (to print), in the CourtWatch colours, with the case, court, date, author and review status at the top and, if you choose, the comments. The file is marked as internal because it names people, and every download is logged in the export log.

### Monitoring coverage page

- New page **Monitoring → Coverage** for editors and analysts: active cases with no monitored hearing in 60 days, high-priority cases without a monitor, planned hearings that were missed, recent hearings without a report, criminal cases missing the answers that decide their time limits, and drafts untouched for two weeks. Each has a tile with its count and a list that opens the case or hearing.

### Hearing calendar

- New **Hearing calendar** (Monitoring menu): the month with the hearings coming up, who attends each one, and which days passed without a monitored hearing. On a phone it is a list of days. A list view has tabs for coming up, not monitored, monitored and cancelled hearings.
- The hearing form and the monitor app have a **Next hearing** field (date and time): the date goes straight into the calendar, for the monitor of the case. Hearings can also be added by hand from the calendar or the case page (**Add to calendar**).
- Monitors can take a hearing nobody attends (**I will attend**); editors choose who attends.
- The monitor who attends gets a **reminder the day before**. Editors and administrators are told about **high-priority hearings in the next 7 days that nobody attends**.
- When a hearing is recorded for that case and day, the planned hearing is marked monitored. **Record the hearing** opens the form on the planned day.
- The dashboard shows the hearings of the coming week, and the case page shows the next planned hearing. The monitor app lists your hearings for the next two weeks and the ones in your courts that nobody attends.
- The demo data includes planned hearings for the coming weeks.

### Warning before a legal time limit runs out

- The monitor of the case, the editors and the administrators are now warned once when 80% of a legal time limit is used (day 48 of 60, day 24 of 30), at most a month ahead, so there is still time to act. The notification names the case, the phase, the days left and the end date. Limits shorter than a week get no warning. The numbers are in `config/deadlines.php`.

### Case priority

- Editors can mark a case as **high**, normal or **low** priority, with a short reason ("I akuzuari në paraburgim", "Interes i lartë publik"…): in the case form, with **Cakto prioritetin** on the case page (also for published cases), or for many cases at once from the list.
- High-priority cases come first in the case list, the review queue (cases, hearings and reports) and the monitor app, where they carry a yellow label. The list has a priority column and filter, and the staff export a priority column.
- Monitors see the priority but cannot change it. It is internal: it never appears on the public portal, to researchers or in the API.

### Public case pages without findings; upload messages in Albanian

- The public case search and case pages no longer show judgment outcomes or postponed, late or closed hearings, and the search no longer filters by judgment. A case shows its court, type, year, offences, the stages it has passed (month and year) and the number of monitored hearings.
- The upload box is fully in Albanian: "Duke u ngarkuar", "Ngarkimi përfundoi", "prekni për ta zhbërë", "Skedari është shumë i madh"…

### Fixed: uploading documents

- PDFs and images could not be uploaded to cases and hearings ("Ngarkimi i skedarit … dështoi") wherever files are stored on S3, as in Docker and production: the browser was sent to the storage server directly, at an address it cannot reach. Uploads now go through the application. The same fix applies to publication PDFs and CSV imports.
- Documents between 12 and 20 MB (and publications up to 50 MB) are accepted, as the forms say.
- The drop zone reads "Tërhiqni skedarin këtu ose zgjidhni një" in Albanian instead of English.

### Public portal: an overview of the monitored cases only

- The home page now shows how many cases and hearings were monitored and in how many courts, with the cases per year, by court, by type and by offence category (the year, court and type filters stay).
- Removed from the public portal: postponement and late-start rates, reasons for postponement, public/closed hearings, conviction rate, first-instance judgments and median days between stages. They are still in the staff dashboard and, for approved researchers, in the research area and the API.
- Open data: new tables "cases and hearings by year and court" and "cases by court"; the tables of postponements, reasons, judgments and durations are gone.

### Staff panel redesign (same colours)

- **Dashboard**: under the greeting, live counts of what waits for you (review queue, reports, your drafts, legal time limits exceeded and ending this week); each opens its list. Exceeded limits are listed with a meter that sets the days over beside the limit. Shares are drawn as bars under their figures.
- **Legal time limits**: every row has a timeline from the start of the phase to the end of its limit.
- **Case page**: the path of a criminal case as a rail of eight steps, with the step it stands on and any exceeded limit marked on it.
- **Hearing page**: a proper title, four facts at a glance (held or postponed, on time or late, public or closed, recording) and answers in words instead of ticks and crosses.
- **Hearing report**: laid out as a document, with its details in a side column.
- **Everywhere**: tabs as a segmented control, the logo's yellow square before card titles, quieter row icons.

### Court structure, legal time limits, hearing reports and a design pass

From the supervisor's notes ("Të dhënat për platformë") and the owner's requests.

- **Courts.** The Commercial Court (two chambers) and the Administrative Court; the Special Chamber of the Supreme Court; the Mitrovica division of the Court of Appeals; the branches in Fushë Kosovë and Novobërdë ("Drenas" is now "Gllogoc"). Each court and branch has its own departments (only Prishtina has the Special Department; branches have the General Department only), and the case form offers only those. Existing databases get all of it from a migration.
- **Legal time limits.** New page **Monitoring → Legal time limits** and a tab inside each criminal case: every phase with a limit in the Criminal Procedure Code (investigation, indictment, initial hearing, scheduling and length of the main trial, announcement and writing of the judgment, appeal), when it started, when it ends and how many days are left or over. Four new questions on the case decide which limit applies (detention, single judge or panel, complex case, extended investigation). Two new stages: "Main trial concluded" and "File received by the Court of Appeals".
- **Notifications.** Every morning the monitor of the case, the editors and the super administrators are told, in the panel and by email, about each limit that was exceeded: once, and once more if the longest limit the law allows passes too. The dashboard lists the limits exceeded right now.
- **Hearing reports.** New section **Monitoring → Hearing reports**: for every hearing the monitor writes what happened and sends it to the editor; the editor edits it, comments, and approves it or sends it back. Each side is notified of the other's comments. Reports are encrypted and internal. A hearing links to its report, and so does the monitor phone app; reports waiting for an editor are in the review queue.
- **Design.** Lists fit the page on a laptop (narrower sidebar, a case in two short lines, icon row actions, rarely used columns hidden by default); only real states are yellow; the dashboard shows your own work first; the category chart labels every bar.
- **Operations.** New scheduled command `php artisan deadlines:check` (05:30 UTC); the limits are numbers in `config/deadlines.php`.

### Researcher charts: everything in the data, more chart types, downloads with the logo

- Split and compare by 29 things in four groups. Time and place: year, month, court, department, prosecution office. Case: type, offence category, offence (article), number of accused, security measure. Hearing: type, venue, public, recording, interpretation, security, phone used, plea agreement, postponed, late, reason for postponement, cause of delay. Accused: gender, nationality, employment status, economic condition, position, defence counsel. Party: role.
- New things to count: accused persons, parties, and the average number of accused per case.
- Twelve chart types: automatic, bars, horizontal bars, stacked, 100 % stacked, lines, area, pie, doughnut, polar area, radar, and table only.
- Downloads:
  - The chart and the table as pictures (PNG), with the CourtWatch logo in the corner, the title, the filters, the notes and the source.
  - The table as Excel (XLSX) or CSV, with the same words above and below it.
  - Every download is recorded in the export log.


All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses
[Conventional Commits](https://www.conventionalcommits.org/).

## [Unreleased] — v1 build

### Added
- Researcher chart builder (`/research/charts`): count verified hearings (postponed, started late, shares, average delay, closed, cases), narrow by years, court, case type and offence category, split by year, month, court, case type, department, offence category or reason for postponement, and compare along a second dimension; bars, stacked bars or lines, a data table with small cells marked, a logged CSV download, and the choice kept in the URL.
- The full list of criminal offences (558 entries from the owner's "Veprat penale" list across 15 codes and laws, with English titles) and the 28 statistics categories they are sorted into (with codes such as KORR, DR, JT), loaded from `database/data` by a migration; `php artisan reference:sync-offences` re-applies the files. Offences and categories outside the list are set inactive, and the earlier placeholder categories are merged into the new ones.
- "Cases by offence category" on the public statistics (suppressed under 5, also as an open-data CSV), on the staff dashboard and in the researcher API statistics.
- Project scaffold: Laravel 13, Filament 5, Livewire 4, Tailwind 4, Pest, Larastan, Pint.
- Docker Compose dev stack (app, Horizon, scheduler, PostgreSQL 16, Redis, MinIO, Mailpit) and a Codespaces dev container that installs, migrates, seeds and serves automatically.
- GitHub Actions CI: Pint, Larastan and Pest on PostgreSQL 16; Dependabot for Composer, npm and Actions.
- Staff panel at `/admin` with login, password reset, profile, mandatory TOTP 2FA (with recovery codes) and a language switcher (Albanian/English).
- 30-minute idle timeout with a warning modal and a "Stay signed in" button (shared across tabs).
- Roles (Super Admin, Editor, Monitor, Analyst, Researcher) and permissions, Shield role editor, user management with monitor court scope and 2FA reset.
- Audit-log viewer; logins, failed logins, logouts, password resets, role/permission changes and model changes are logged.
- Full database schema for reference data, cases, parties, charges, stages, hearings, measures, sentences, administrative/civil details, workflow history, attachments, saved filters, publications, export logs, researcher profiles and legacy-import bookkeeping.
- Reference data: 16 tables (courts, branches, departments, divisions, prosecution offices, judges, prosecutors, monitors, applicants, criminal codes, criminal offences, categories, nationalities, defendant positions, economic statuses, security measure types) with CRUD, search, bilingual names, soft delete/restore, merge duplicates and CSV import with templates.
- Seeded public structure: the 7 basic courts and their branches, Court of Appeals, Supreme Court, court departments and divisions, prosecution offices, the criminal codes with the full list of criminal offences and their statistics categories; fake judges and prosecutors in development.
- Cases: list with faceted filters, create/edit with duplicate-number warning and administrative/civil details, and a case workspace with tabs for overview, parties & charges, stages timeline (chronology validation), hearings, measures & sentences, documents and history.
- Hearings: phone-friendly form pre-filled from the case, conditional follow-up questions, hearing date not in the future, autosaved drafts and "recently used" values first in selects.
- Monitor app (`/m`): installable PWA with offline drafts in IndexedDB, an outbox that syncs when back online, and "send for review".
- Private attachments with signed, expiring download links.
- Demo data: about 200 fake cases with parties, charges, stage timelines, hearings, measures, sentences and review history.
- Review workflow for cases and hearings: submit for review, start review, approve, return with a mandatory comment, publish/unpublish; a diff of changes since the last reviewed version; review queue with a badge; database and email notifications; full transition history on each record.
- Search: global search (Ctrl/Cmd+K) and list search across case/indictment/police numbers (with typo tolerance via pg_trgm), judges, offences and party names (blind index).
- Saved filters (private or shared) on the case and hearing lists; filters and search are kept in the URL.
- Bulk actions: assign monitor, change status (through the review workflow), export selected, soft delete (Super Admin only); CSV/XLSX export of filtered lists; export log screen. Every export is logged.
- Analytics dashboard filterable by date range, court and case type: headline stats, hearings over time, postponement rate (by court/judge/case type) and reasons, punctuality and delay causes, public vs closed, recording and interpretation compliance, median days between stages, indictment outcomes, conviction vs acquittal, sentence distribution, plea agreements, appeal outcomes, seizure and confiscation requested vs granted. Monitors see their drafts and returned hearings instead.
- Public portal at `/sq` and `/en`: home with headline statistics and interactive charts by year, court and case type (Apache ECharts), anonymized case search and case pages, reports & publications, methodology, about and data-protection pages, open-data CSV downloads, language switcher, SEO meta tags, `hreflang` and a sitemap. Every aggregate under 5 is suppressed; no personal names are ever shown.
- Publications management for editors.
- Automated privacy test that crawls every public route and component and fails if a personal name or case number appears.
- Researcher area at `/research`: self-registration with institution and research purpose, approval status page, versioned data-use agreement, anonymized dataset downloads (cases, parties, hearings; CSV/XLSX) and personal API tokens. Every download is logged.
- "Researchers" screen in the staff panel to approve, reject or suspend researcher accounts, with e-mail notifications; suspension revokes all tokens.
- Read-only researcher API at `/api/v1` (cases, parties, hearings, aggregate statistics, reference lists) with Sanctum tokens, rate limiting, filters, pagination, Albanian/English labels and logging of every request; OpenAPI docs at `/docs/api`.
- The privacy test now also crawls every researcher page, every API endpoint, the research downloads and the API docs.
- Legacy migration toolkit (`migration/`): `php artisan legacy:import --connection=legacy` reads the old MySQL database read-only, groups the flat rows into cases, removes duplicates from reference data, maps free text to codes, sends everything it cannot map to `legacy_review_items` (encrypted) and writes a reconciliation report; idempotent and re-runnable, with `--dry-run`, `--module` and `--limit`. `legacy:inspect` compares the mapping with the legacy schema; `legacy:fixture` builds a fake legacy database for trials.
- "Legacy review" screen in the staff panel to work through the import's review items (filters, decrypted details, link to the case, resolve/reopen).
- `docs/MIGRATION.md`: how to run the migration safely on the server or a secure computer.
- Security headers on every response (CSP, HSTS over HTTPS, X-Frame-Options, Referrer-Policy, Permissions-Policy), an account lock after repeated failed sign-ins (on top of the per-IP limit), and bilingual error pages without technical details.
- Health check `/up` now verifies the database and the cache; `/horizon` is limited to Super Admins with 2FA.
- Daily encrypted backups (database + private files) to an off-site S3-compatible disk, with cleanup and monitoring.
- Production deployment: `Dockerfile` (FrankenPHP with automatic HTTPS), `docker-compose.prod.yml`, Caddyfile and entrypoint, `php artisan app:create-admin`, and `docs/DEPLOY.md` (VPS setup, backups and restore, updates, monitoring, security checklist).
- Playwright smoke tests (`npm run e2e`): portal in both languages, staff sign-in through the real 2FA set-up, dashboard, review queue, monitor app on a phone-sized screen, approved and pending researchers.
- A GitHub Actions workflow that runs `docker compose up` on a clean machine and builds and starts the production stack over HTTPS.
- Full README (setup with Docker, Codespaces or locally, demo logins, commands) and staff user guides in Albanian and English.

### Changed
- After the owner's review: the reason for a hearing's delay is multi-choice (trial panel, prosecutor, defence lawyer, accused, witness, other); hearings ask whether there was a plea agreement (staff form and monitor app); the former "economic status" list is now **employment status**, and accused have a separate **economic condition** (no data, poor, average, high, social assistance, other). "Receives social assistance" moved from employment status to economic condition. Security measures gain "Other". In the API and research datasets, `delay_cause` became `delay_causes` (a list) and `economic_status` became `employment_status`, with new `economic_condition` and `plea_agreement` fields.
- Page titles in the staff panel are no longer Title Cased, so Albanian labels read correctly.
- The API documentation loads its libraries from this server instead of public CDNs.
- Development storage: MinIO (whose Docker images are no longer published) is replaced by RustFS, an S3-compatible server with the same API and ports; `php artisan app:ensure-bucket` creates the private bucket.
- New visual design across the whole platform, following the owner's mockups (texts, fields and flows are unchanged): only navy and yellow on white and a light grey background (no red, orange or green anywhere), the Plus Jakarta Sans font (served from this site) and a new logo, favicon and app icon.
  - Staff panel and researcher area: a navy sidebar with the logo at the top and the active page in yellow, the search on the left of the top bar, larger bold headings, clean white cards and tables, one yellow main button per screen (editing is a white button, workflow steps are navy), navy switches, and status badges told apart by style: solid navy (approved), solid yellow (published), yellow tint (in review), navy tint (submitted, case types), navy outline (returned), grey (draft). Errors are shown in bold navy. Dark mode follows the same colours.
  - Public portal: navy header and footer, a navy introduction band on the home page, the headline numbers in one card with icons, charts in navy, yellow and grey (the latest year in yellow), filters in a side panel next to the case results, a navy step timeline on case pages and covers on report cards.
  - Monitor app: navy header, a yellow "new hearing" button, chosen answers in yellow with a check mark, and draft states told apart by style (draft yellow tint, waiting light navy, sent solid navy, error solid yellow).
  - The API documentation, error pages and the idle-timeout warning use the same two colours.
- Public portal design pass (same colours, texts and pages):
  - Every inner page (case search, case page, reports, open data, methodology, about, data protection) opens with the same navy band as the home page; the header stays at the top while scrolling.
  - Home: the filters and the six headline numbers share one panel over the introduction band; the introduction arrives once on load (not under reduced motion).
  - Charts: values printed at the end of each bar; doughnut charts no longer cut their labels off (the legend wraps underneath, the share is in the tooltip); axis text at 13px.
  - Case and report cards are one link each, lift slightly on hover and show the case reference above the court; report covers show the type instead of repeating the logo.
  - Labels in sentence case instead of spaced capitals, reading text at 15–16px, buttons and controls at least 44px high, a full-width phone menu with a close icon, pagination with the count above the page buttons.
- Staff panel, researcher area, monitor app and error pages design pass (same colours and texts):
  - Panels: sidebar group names and table column headings in sentence case; on detail pages a small grey label over a navy value; the active tab is a navy tint with a yellow bar; buttons step up on hover and press on click with a yellow focus ring; sign-in and two-factor pages sit on a navy band.
  - Workflow buttons are all navy ("Start review" and "Publish" were yellow), so each screen keeps one yellow main button.
  - Dashboard: an icon on every headline figure, the public/closed chart is a doughnut like the others, the timeline's month labels are straight and thinned out.
  - Monitor app: the navy header runs the full window width, section headings in sentence case, larger tap targets and text (13px minimum), a press response on buttons, an arrow on recently sent rows.
  - Error pages: the navy band and a yellow "Go to the home page" button.
- Second design pass with the design-taste-frontend skill (same colours, texts and functions):
  - Home: the first screen is a split hero: the question and the two actions at the left, the real case search at the right (the three latest verified cases, anonymized as everywhere on the portal) with a live "Last update" month. The statistics have a visible heading; chart titles are headings above the charts.
  - Home: a "Methodology" section walks through its four steps (monitoring, verification, indicators, privacy) beside a drawing of the matching part of the platform; on a large screen the section holds while the steps open one at a time (the skill's pinned-chapters moment, served from `public/assets/moments`); on phones and under reduced motion every step stands with its picture.
  - Home: the page closes with the tagline set large and "Search monitored cases" above the footer links; "All reports" is a button under the latest reports.
  - Every public section sits on one container (1280px, the gutter as margin); the language switch is a quiet navy toggle; focus outlines are navy on light grounds and yellow on navy.
  - Staff and researcher sign-in, two-factor and password pages: a navy brand panel at the left (logo, tagline, the privacy promise or the researchers' first rule) and the form at the right; the page heading arrives once on load.
- New logo mark: a thick yellow square frame with its top-left and bottom-right corners cut on the diagonal (one drawing in `resources/views/partials/logo-mark.blade.php`, used by the portal, both panels, the monitor app and the error pages); new favicon and app icons.
- Charts redrawn (portal and staff dashboard): one colour (navy) with yellow only for the latest year; the doughnuts are now ranked horizontal bars (largest first); the portal's comparisons are HTML bar lists with the value at each bar's end and nothing clipped; thin bars with rounded ends, hairline grids, white tooltips; the staff dashboard's slanted labels are gone (horizontal bars). Fixed: counts in the portal charts' data tables no longer show a stray "%".
- Public portal: a "Sign in" menu in the header (and in the phone menu) with the two signed-in areas, Staff (`/admin`) and Researchers (`/research`), so nobody has to type the address.
- Staff panel revamp:
  - The dashboard opens with a welcome band: the person's name, role and today's date, and only the actions their permissions allow (the review queue with its count, new case, new hearing, the monitor app for monitors).
  - The sidebar's current page is a light tint with a yellow marker and a yellow icon instead of a solid yellow pill; quieter group labels and hover states.
  - Smaller, crisper page headings; tables with a tinted header row; underline tabs; cards with a hairline and a 1px lift; the case and hearing lists show a labelled "Filter" button.
  - New app shell for both panels: the window is a navy frame (top bar and sidebar as one surface, a translucent search pill, white icons) and every page sits on a light, rounded sheet inset into it.
  - Headline figures: the label first, the figure larger, the icon as a chip in the corner. Table toolbars are one row (the filter button beside the search). Dashboard filters sit two per row on phones.
  - Researcher home: a navy status band (where the account stands, what to do next) and the data rules as numbered cards.

### Fixed
- One language per page, everywhere: English pages are fully English and Albanian pages fully Albanian.
  - Staff panel: reference data (courts, branches, offences, categories, offices, measures and the rest) shows its name in the interface's language in lists, dropdowns and filters (the other languages stay as hidden, toggleable columns); publication titles likewise.
  - Albanian added for 230+ interface strings that showed in English: Filament's own texts (two-factor set-up and sign-in, search, tables, selects, password fields, pagination, notifications), about 60 missing validation messages, and the public pagination ("Showing … results").
  - Audit log descriptions are shown in the interface's language (rebuilt from the stored event).
  - Error pages show one language: English under /en, otherwise the visitor's choice, else Albanian.
  - The portal's chart no longer adds ECharts' own English description; the monitor app says "Në linjë".
- Staff panel: the subtitle under the CourtWatch logo is "Monitorimi" / "Monitoring".
- In GitHub Codespaces the home page could send the browser to `localhost:8000` (the visitor's own computer), because the app saw the forwarded request as coming to localhost. In development, links are now built from `APP_URL` whenever it is an https address (the dev container sets it to the Codespace's address).
- `TRUSTED_PROXIES` in `.env` was ignored (it was read before `.env` is loaded), so behind a proxy such as GitHub Codespaces the pages linked their styles and scripts over http:// and the browser blocked them. The setting is now read on every request (`config/trustedproxy.php`), and the dev container trusts the Codespaces proxy.
- The introduction of the API documentation was shown as raw Markdown in a code box (indented text in `config/scribe.php`).
- `composer docs:api` deleted the self-hosted libraries of the API documentation (Scribe empties `public/vendor/scribe`); they now live in `public/docs-assets`.
- `docker compose up` failed on a clean machine because the `minio/minio` and `minio/mc` images can no longer be pulled.
- The production stack crashed at start when `BACKUP_NOTIFICATION_EMAIL` was left empty (the backup package rejects an empty recipient); it now falls back to the sender address.
