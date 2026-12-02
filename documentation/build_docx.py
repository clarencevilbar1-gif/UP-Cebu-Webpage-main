"""Build the DOCX only – images must already exist in documentation/assets/."""
import os
from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.oxml import parse_xml
from docx.oxml.ns import nsdecls

OUT_DIR = r"c:\xampp\htdocs\up_cebu\documentation"
IMG_DIR = os.path.join(OUT_DIR, "assets")
p1 = os.path.join(IMG_DIR, "flowchart_staff.png")
p2 = os.path.join(IMG_DIR, "flowchart_director.png")
p3 = os.path.join(IMG_DIR, "flowchart_admin.png")

doc = Document()
for s in doc.sections:
    s.top_margin = Inches(1.0); s.bottom_margin = Inches(1.0)
    s.left_margin = Inches(1.0); s.right_margin = Inches(1.0)

def set_cell_bg(cell, fill):
    cell._tc.get_or_add_tcPr().append(parse_xml(f'<w:shd {nsdecls("w")} w:fill="{fill}"/>'))

def set_cell_mar(cell, t=100, b=100, l=150, r=150):
    cell._tc.get_or_add_tcPr().append(parse_xml(
        f'<w:tcMar {nsdecls("w")}><w:top w:w="{t}" w:type="dxa"/>'
        f'<w:bottom w:w="{b}" w:type="dxa"/><w:left w:w="{l}" w:type="dxa"/>'
        f'<w:right w:w="{r}" w:type="dxa"/></w:tcMar>'))

def callout(title, text, bg="FDFBF7", bc="7B1113"):
    tbl = doc.add_table(rows=1, cols=1); tbl.alignment = WD_TABLE_ALIGNMENT.CENTER
    c = tbl.cell(0, 0); c.width = Inches(6.5)
    set_cell_bg(c, bg); set_cell_mar(c, 140, 140, 200, 200)
    c._tc.get_or_add_tcPr().append(parse_xml(
        f'<w:tcBorders {nsdecls("w")}><w:left w:val="single" w:sz="24" w:space="0" w:color="{bc}"/>'
        f'<w:top w:val="none"/><w:right w:val="none"/><w:bottom w:val="none"/></w:tcBorders>'))
    p = c.paragraphs[0]; p.paragraph_format.space_before = Pt(0); p.paragraph_format.space_after = Pt(2)
    rt = p.add_run(title + "\n"); rt.font.name = "Calibri"; rt.font.size = Pt(10.5)
    rt.font.bold = True; rt.font.color.rgb = RGBColor(123, 17, 19)
    rb = p.add_run(text); rb.font.name = "Calibri"; rb.font.size = Pt(9.5)
    rb.font.color.rgb = RGBColor(55, 65, 81)
    doc.add_paragraph().paragraph_format.space_after = Pt(6)

def step_list(steps, color):
    for t, d in steps:
        p = doc.add_paragraph()
        p.paragraph_format.space_before = Pt(3); p.paragraph_format.space_after = Pt(4)
        r1 = p.add_run("\u2022 " + t + ": "); r1.bold = True; r1.font.color.rgb = color
        r2 = p.add_run(d); r2.font.color.rgb = RGBColor(55, 65, 81)

# ── Title Page ───────────────────────────────────────────────────────
tp = doc.add_paragraph(); tp.paragraph_format.space_after = Pt(4)
tr = tp.add_run("UNIVERSITY OF THE PHILIPPINES CEBU\nTECHNOLOGY TRANSFER & BUSINESS DEVELOPMENT OFFICE")
tr.font.name = "Calibri"; tr.font.size = Pt(11); tr.font.bold = True; tr.font.color.rgb = RGBColor(123, 17, 19)

sp = doc.add_paragraph(); sp.paragraph_format.space_after = Pt(8)
sr = sp.add_run("System Role Workflows & Operational Flowcharts Specification")
sr.font.name = "Calibri"; sr.font.size = Pt(20); sr.font.bold = True; sr.font.color.rgb = RGBColor(31, 41, 55)

mp = doc.add_paragraph(); mp.paragraph_format.space_after = Pt(16)
mr = mp.add_run("Document Scope: Role-Based Access Control (RBAC), Governance, Operations & Quality Review\nTarget Audience: Faculty, Project Supervisors, Interns, and Developers\nPlatform: Laravel 11 MVC Platform (UP Cebu TTBDO Portal)")
mr.font.name = "Calibri"; mr.font.size = Pt(9.5); mr.font.color.rgb = RGBColor(107, 114, 128)

callout("Executive Summary",
    "This document formalizes the tripartite governance model implemented within the UP Cebu TTBDO web platform. "
    "The system clearly delineates operational execution, executive oversight, and administrative governance among three primary roles: "
    "Staff Member, Director, and Administrator. Each role possesses distinct permissions, operational boundaries, and workflows "
    "ensuring agility in daily content publishing while upholding university quality standards and audit controls.")

# ── Permission Matrix ────────────────────────────────────────────────
doc.add_heading("1. Role Authority & Permission Matrix", level=2)
doc.add_paragraph("The following matrix summarizes the precise permissions granted to each user role within the platform\u2019s authentication guard (admins):").paragraph_format.space_after = Pt(8)

tbl = doc.add_table(rows=7, cols=4); tbl.alignment = WD_TABLE_ALIGNMENT.CENTER
for ci, h in enumerate(["Functional Capability", "Staff Role", "Director Role", "Administrator Role"]):
    c = tbl.cell(0, ci); c.paragraphs[0].text = h
    c.paragraphs[0].runs[0].font.bold = True; c.paragraphs[0].runs[0].font.size = Pt(9.5)
    c.paragraphs[0].runs[0].font.color.rgb = RGBColor(255, 255, 255)
    set_cell_bg(c, "7B1113"); set_cell_mar(c, 120, 120, 120, 120)
for ri, rd in enumerate([
    ["Direct Content Authoring (Events, Daily Logs, News)", "YES (Instant Publish)", "NO (Read & Review Only)", "YES (Full Authority)"],
    ["Public Calendar Immediate Visibility", "YES (approval_status = approved)", "YES (Can view live)", "YES (Can view live)"],
    ["Quality Feedback Comments (director_comments)", "NO (Addresses feedback)", "YES (canReview = true)", "YES (canReview = true)"],
    ["Official Inquiry Approval Authority", "YES (Can coordinate)", "NO (Strategic review only)", "YES (canApprove = true)"],
    ["Inquiry Turnaround Tracking (Days)", "YES", "YES", "YES"],
    ["Content & Record Permanent Deletion", "NO (canDelete = false)", "NO (canDelete = false)", "YES (canDelete = true)"],
], 1):
    bg = "F9FAFB" if ri % 2 == 1 else "FFFFFF"
    for ci, t in enumerate(rd):
        c = tbl.cell(ri, ci); c.paragraphs[0].text = t; c.paragraphs[0].runs[0].font.size = Pt(9)
        if ci == 0: c.paragraphs[0].runs[0].font.bold = True
        set_cell_bg(c, bg); set_cell_mar(c, 100, 100, 120, 120)
doc.add_paragraph().paragraph_format.space_after = Pt(14)

# ── Section 2: Staff ─────────────────────────────────────────────────
doc.add_page_break()
doc.add_heading("2. Staff Member Role: Operational Execution & Instant Publishing", level=1)
doc.add_paragraph("The Staff role constitutes the operational backbone of the UP Cebu TTBDO platform. Staff members manage the day-to-day scheduling of visits, incubation activities, consultations, and research announcements. To eliminate bureaucratic delays, activities created by Staff publish immediately to the live public calendar without requiring an approval waiting period.").paragraph_format.space_after = Pt(8)
callout("Key Staff Responsibilities",
    "\u2022 Create and manage activities, study tours, university visits, and workshops with instant public publication.\n"
    "\u2022 Author daily activity logs (photos, descriptions, chronological timestamps) for multi-day events.\n"
    "\u2022 Review incoming consultation inquiries, track response turnaround time (by calendar days), and monitor visit countdowns.\n"
    "\u2022 Action bookings by approving or declining (triggering automated branded email notices to clients).\n"
    "\u2022 Observe and address constructive feedback left by the Director on live published events.\n"
    "\u2022 Post news articles and grant calls with standardized metadata (author fixed strictly to TTBDO).")
doc.add_heading("2.1 Staff Role Flowchart", level=2)
doc.add_picture(p1, width=Inches(6.4))
doc.add_paragraph().paragraph_format.space_after = Pt(8)
doc.add_heading("2.2 Step-by-Step Staff Process Walkthrough", level=2)
step_list([
    ("Step 1: Authentication & Dashboard", "Staff logs in via /admin/login. The system verifies credentials and routes to the Staff Operations Dashboard, displaying real-time metrics for live activities, pending inquiries, and feedback notifications."),
    ("Step 2: Module Selection", "Staff chooses among three operational modules: (A) Activities & Events, (B) Inquiries & Bookings, or (C) News & Grants."),
    ("Step 3A: Event Scheduling & Instant Publishing", "Staff enters event details (Title, Start/End Date, Venue, Category). Upon submission, the event is immediately assigned approval_status = 'approved' and appears on the public innovation calendar."),
    ("Step 3B: Daily Breakdowns & Documentation", "Staff attaches chronological logs (event_logs) containing daily summaries, speaker notes, and photo uploads for multi-day events."),
    ("Step 3C: Addressing Director Feedback", "When the Director submits quality guidance, the live event displays the director_comments. Staff reads the note, makes the recommended refinements, and saves. The event stays continuously live."),
    ("Step 3D: Inquiry Management & Turnaround Tracking", "Staff reviews incoming booking requests. The system calculates turnaround in calendar days. If scheduled visit dates exist, a live countdown badge (In X days, Tomorrow, Today!) assists with preparation."),
    ("Step 3E: Booking Actions & Notifications", "Staff assigns internal coordination notes (admin_notes). Approving or declining sends an official university notification email to the client with their organization name included."),
], RGBColor(123, 17, 19))

# ── Section 3: Director ──────────────────────────────────────────────
doc.add_page_break()
doc.add_heading("3. Director Role: Executive Oversight & Quality Review", level=1)
doc.add_paragraph("The Director role represents executive governance and quality assurance. Rather than becoming a bottleneck through mandatory pre-publication sign-offs, the Director acts as an active observer. The Director inspects live published content and leaves structured recommendations to maintain the university\u2019s institutional standards.").paragraph_format.space_after = Pt(8)
callout("Key Director Responsibilities",
    "\u2022 Executive oversight across all published events, incubation tracks, and daily photo documentations.\n"
    "\u2022 Submit non-destructive quality guidance via the Review Feedback modal (director_comments).\n"
    "\u2022 Strategically evaluate incoming technology transfer, patent, and licensing proposals (reviewed, rejected/revision, or in_review).\n"
    "\u2022 Automatic dispatch of in-system notifications to Staff and Admin upon feedback submission.\n"
    "\u2022 Non-mutating observer pattern: Cannot directly alter staff-authored content or delete records.")
doc.add_heading("3.1 Director Role Flowchart", level=2)
doc.add_picture(p2, width=Inches(6.4))
doc.add_paragraph().paragraph_format.space_after = Pt(8)
doc.add_heading("3.2 Step-by-Step Director Process Walkthrough", level=2)
step_list([
    ("Step 1: Executive Authentication", "Director signs in via /admin/login. The guard confirms role = 'director' (canReview = true, canEdit = false, canDelete = false)."),
    ("Step 2: Executive Quality Dashboard", "The dashboard highlights high-level activity summaries, incoming partnership proposals, and pending review queues."),
    ("Step 3A: Live Calendar Observation", "Director opens the Activities Calendar and inspects live event entries and daily breakdowns posted by Staff."),
    ("Step 3B: Quality Assessment Decision", "Director evaluates whether the entry meets university communication standards: (A) If satisfactory, no action needed; (B) If adjustments are desired, Director opens the Quality Feedback Modal."),
    ("Step 3C: Submitting Feedback Comments", "Director enters feedback notes into director_comments. Upon saving, the event remains live on the public site while automatically alerting Staff and Admin in the system."),
    ("Step 3D: Strategic Inquiry Review", "Director inspects client proposals and submits an executive decision: 'reviewed' (endorse), 'rejected' (request revision), or 'in_review'."),
], RGBColor(184, 134, 11))

# ── Section 4: Admin ─────────────────────────────────────────────────
doc.add_page_break()
doc.add_heading("4. Administrator Role: System Governance & Maintenance", level=1)
doc.add_paragraph("The Administrator role exercises comprehensive governance over the platform. Admins possess complete operational, review, approval, and administrative rights (canEdit, canReview, canApprove, canDelete). The Admin acts as the ultimate authority for content corrections, inquiry approvals, audit trail monitoring, and record deletion.").paragraph_format.space_after = Pt(8)
callout("Key Administrator Responsibilities",
    "\u2022 Direct content governance: Author, update, or correct any published event, daily log, news article, or calendar entry.\n"
    "\u2022 Quality review resolution: Address or clear Director review recommendations once verified.\n"
    "\u2022 Sole deletion authority (canDelete = true): Only Administrators can permanently remove events, daily logs, news, or inquiries.\n"
    "\u2022 Official booking approvals: Exercise official approval authority over client consultation and facility booking requests.\n"
    "\u2022 Operational monitoring: Track staff response turnaround times and visit countdowns.\n"
    "\u2022 System settings maintenance: Configure campus contact details, social media links, hero banner copy, and notification logs.")
doc.add_heading("4.1 Administrator Role Flowchart", level=2)
doc.add_picture(p3, width=Inches(6.4))
doc.add_paragraph().paragraph_format.space_after = Pt(8)
doc.add_heading("4.2 Step-by-Step Administrator Process Walkthrough", level=2)
step_list([
    ("Step 1: Admin Authentication", "Administrator logs in via /admin/login. Guard confirms role = 'admin' with full permissions across all gates."),
    ("Step 2: Governance Dashboard", "The dashboard displays full audit metrics: pending reviews, turnaround performance, live activities, news, and system activity logs."),
    ("Step 3A: Content Governance & Corrections", "Admin reviews live publications. If a typo, incorrect date, or venue error occurs, Admin directly edits and updates the record."),
    ("Step 3B: Permanent Record Deletion", "If a duplicated, test, or obsolete record is identified, only the Administrator has the authority to execute permanent deletion (destroy)."),
    ("Step 3C: Official Inquiry Approvals", "Admin reviews inquiries endorsed by the Director or coordinated by Staff. Admin executes final approval (approved_by, approved_at), triggering confirmation emails."),
    ("Step 3D: Performance & Visit Countdown Monitoring", "Admin monitors how many calendar days elapsed before staff actioned bookings and oversees upcoming visit schedules."),
    ("Step 3E: Site Configuration", "Admin maintains platform-wide settings (header contacts, footer office addresses, banner texts, and system audit trails)."),
], RGBColor(21, 128, 61))

# ── Section 5: Tripartite ────────────────────────────────────────────
doc.add_page_break()
doc.add_heading("5. Tripartite Collaboration Lifecycle (End-to-End)", level=1)
doc.add_paragraph("The power of the UP Cebu TTBDO architecture lies in how the three roles seamlessly collaborate across an activity\u2019s lifecycle without deadlocks:").paragraph_format.space_after = Pt(8)
tc = doc.add_table(rows=5, cols=3); tc.alignment = WD_TABLE_ALIGNMENT.CENTER
for ci, h in enumerate(["Phase", "Responsible Role", "Action & Architectural Impact"]):
    c = tc.cell(0, ci); c.paragraphs[0].text = h
    c.paragraphs[0].runs[0].font.bold = True; c.paragraphs[0].runs[0].font.size = Pt(9.5)
    c.paragraphs[0].runs[0].font.color.rgb = RGBColor(255, 255, 255)
    set_cell_bg(c, "7B1113"); set_cell_mar(c, 120, 120, 120, 120)
for ri, rd in enumerate([
    ["1. Inception & Publishing", "Staff Member", "Staff creates the event or booking. Event is immediately assigned 'approved' and appears on public calendar. No bottleneck."],
    ["2. Quality Review", "Director", "Director inspects the live event and enters feedback notes in director_comments. Event remains live; in-system alert notifies staff."],
    ["3. Refinement & Resolution", "Staff / Admin", "Staff reviews Director feedback and updates the event copy or attaches daily photos. Event stays continuously updated."],
    ["4. Governance & Audit", "Administrator", "Admin oversees turnaround metrics, approves client bookings, resolves any governance flags, and archives completed records."],
], 1):
    bg = "F9FAFB" if ri % 2 == 1 else "FFFFFF"
    for ci, t in enumerate(rd):
        c = tc.cell(ri, ci); c.paragraphs[0].text = t; c.paragraphs[0].runs[0].font.size = Pt(9)
        if ci == 0: c.paragraphs[0].runs[0].font.bold = True
        set_cell_bg(c, bg); set_cell_mar(c, 100, 100, 120, 120)
doc.add_paragraph().paragraph_format.space_after = Pt(14)
callout("Conclusion & Best Practices",
    "By maintaining these distinct boundaries, the UP Cebu TTBDO platform ensures:\n"
    "1. Agility: Staff can immediately publish visits and announcements without waiting for approval queues.\n"
    "2. Quality: The Director can guide, review, and enhance institutional standards in a non-blocking observer pattern.\n"
    "3. Integrity: The Administrator retains ultimate governance authority to approve, correct, or delete records.")

DOCX_PATH = os.path.join(OUT_DIR, "UP_Cebu_TTBDO_Role_Flowcharts_v2.docx")
doc.save(DOCX_PATH)
print("DOCX saved to:", DOCX_PATH)
