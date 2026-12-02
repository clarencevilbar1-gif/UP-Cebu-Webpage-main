"""
UP Cebu TTBDO – Role Flowcharts (Staff, Director, Admin)
Generates 3 high-resolution PNG flowchart images using matplotlib,
then compiles them into a single Word .docx document.

Flowchart conventions used:
  • Rounded rectangle (stadium) = Start / End terminators
  • Rectangle                   = Process / Action step
  • Diamond                     = Decision (Yes / No)
  • All connector lines are orthogonal (right-angle turns only)
  • Every decision branch is labeled Yes / No
"""

import os
import textwrap
import matplotlib
matplotlib.use('Agg')
import matplotlib.pyplot as plt
import matplotlib.patches as patches
from matplotlib.patches import FancyBboxPatch, FancyArrowPatch
from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT, WD_ALIGN_VERTICAL
from docx.oxml import OxmlElement, parse_xml
from docx.oxml.ns import nsdecls, qn

# ── Paths ────────────────────────────────────────────────────────────
OUT_DIR = r"c:\xampp\htdocs\up_cebu\documentation"
os.makedirs(OUT_DIR, exist_ok=True)
IMG_DIR = os.path.join(OUT_DIR, "assets")
os.makedirs(IMG_DIR, exist_ok=True)

# ── Palette ──────────────────────────────────────────────────────────
MAROON        = "#7B1113"
DARK_MAROON   = "#4A0A0B"
GOLD          = "#C59B27"
LIGHT_GOLD    = "#FBF4E2"
GREEN         = "#15803D"
LIGHT_GREEN   = "#DCFCE7"
BLUE          = "#1D4ED8"
LIGHT_BLUE    = "#DBEAFE"
RED           = "#B91C1C"
LIGHT_RED     = "#FEE2E2"
GRAY          = "#4B5563"
LIGHT_GRAY    = "#F3F4F6"
ARROW_COLOR   = "#374151"
LABEL_BG      = "#FFFFFF"

# ── Shared drawing helpers ───────────────────────────────────────────

def _wrap(text, width=22):
    """Wrap long text for inside boxes."""
    lines = text.split('\n')
    wrapped = []
    for line in lines:
        wrapped.extend(textwrap.wrap(line, width) if len(line) > width else [line])
    return '\n'.join(wrapped)


class FlowchartBuilder:
    """Stateful helper that places standard flowchart shapes and
    connects them with clean orthogonal (right-angle) arrows."""

    def __init__(self, ax, fig):
        self.ax = ax
        self.fig = fig

    # ── Shapes ───────────────────────────────────────────────────────

    def terminal(self, cx, cy, w, h, text, bg=LIGHT_GREEN, border=GREEN,
                 text_color="#1F2937", fontsize=9, bold=True):
        """Rounded rectangle (start / end terminator)."""
        x, y = cx - w/2, cy - h/2
        box = FancyBboxPatch((x, y), w, h,
                             boxstyle="round,pad=0.3,rounding_size=1.8",
                             facecolor=bg, edgecolor=border, linewidth=2.2, zorder=2)
        self.ax.add_patch(box)
        self.ax.text(cx, cy, _wrap(text, 28), color=text_color,
                     fontsize=fontsize, fontweight='bold' if bold else 'normal',
                     ha='center', va='center', multialignment='center', zorder=3)

    def process(self, cx, cy, w, h, text, bg=LIGHT_BLUE, border=BLUE,
                text_color="#1F2937", fontsize=8.5, bold=False):
        """Rectangle (process step)."""
        x, y = cx - w/2, cy - h/2
        box = FancyBboxPatch((x, y), w, h,
                             boxstyle="round,pad=0.15,rounding_size=0.5",
                             facecolor=bg, edgecolor=border, linewidth=1.6, zorder=2)
        self.ax.add_patch(box)
        self.ax.text(cx, cy, _wrap(text, 24), color=text_color,
                     fontsize=fontsize, fontweight='bold' if bold else 'normal',
                     ha='center', va='center', multialignment='center', zorder=3)

    def decision(self, cx, cy, w, h, text, bg=LIGHT_GOLD, border=GOLD,
                 text_color="#1F2937", fontsize=8):
        """Diamond (decision)."""
        pts = [(cx, cy - h/2), (cx + w/2, cy), (cx, cy + h/2), (cx - w/2, cy)]
        poly = patches.Polygon(pts, closed=True,
                               facecolor=bg, edgecolor=border, linewidth=2, zorder=2)
        self.ax.add_patch(poly)
        self.ax.text(cx, cy, _wrap(text, 20), color=text_color,
                     fontsize=fontsize, fontweight='bold',
                     ha='center', va='center', multialignment='center', zorder=3)

    # ── Connectors ───────────────────────────────────────────────────

    def arrow_down(self, cx, y_from, y_to, label=""):
        """Vertical downward arrow."""
        self.ax.annotate('', xy=(cx, y_to), xytext=(cx, y_from),
                         arrowprops=dict(arrowstyle="-|>", color=ARROW_COLOR,
                                         lw=1.6, mutation_scale=14), zorder=1)
        if label:
            my = (y_from + y_to) / 2
            self.ax.text(cx + 1.5, my, label, fontsize=7.5, fontweight='bold',
                         color=MAROON, ha='left', va='center',
                         bbox=dict(boxstyle="round,pad=0.15", fc=LABEL_BG, ec="none", alpha=0.95),
                         zorder=4)

    def arrow_up(self, cx, y_from, y_to, label=""):
        """Vertical upward arrow."""
        self.ax.annotate('', xy=(cx, y_to), xytext=(cx, y_from),
                         arrowprops=dict(arrowstyle="-|>", color=ARROW_COLOR,
                                         lw=1.6, mutation_scale=14), zorder=1)

    def arrow_right(self, x_from, x_to, cy, label=""):
        """Horizontal rightward arrow."""
        self.ax.annotate('', xy=(x_to, cy), xytext=(x_from, cy),
                         arrowprops=dict(arrowstyle="-|>", color=ARROW_COLOR,
                                         lw=1.6, mutation_scale=14), zorder=1)
        if label:
            mx = (x_from + x_to) / 2
            self.ax.text(mx, cy + 1.2, label, fontsize=7.5, fontweight='bold',
                         color=MAROON, ha='center', va='bottom',
                         bbox=dict(boxstyle="round,pad=0.15", fc=LABEL_BG, ec="none", alpha=0.95),
                         zorder=4)

    def arrow_left(self, x_from, x_to, cy, label=""):
        """Horizontal leftward arrow."""
        self.ax.annotate('', xy=(x_to, cy), xytext=(x_from, cy),
                         arrowprops=dict(arrowstyle="-|>", color=ARROW_COLOR,
                                         lw=1.6, mutation_scale=14), zorder=1)
        if label:
            mx = (x_from + x_to) / 2
            self.ax.text(mx, cy + 1.2, label, fontsize=7.5, fontweight='bold',
                         color=MAROON, ha='center', va='bottom',
                         bbox=dict(boxstyle="round,pad=0.15", fc=LABEL_BG, ec="none", alpha=0.95),
                         zorder=4)

    def line_h(self, x_from, x_to, cy):
        """Plain horizontal line (no arrowhead)."""
        self.ax.plot([x_from, x_to], [cy, cy], color=ARROW_COLOR, lw=1.6, zorder=1)

    def line_v(self, cx, y_from, y_to):
        """Plain vertical line (no arrowhead)."""
        self.ax.plot([cx, cx], [y_from, y_to], color=ARROW_COLOR, lw=1.6, zorder=1)

    def elbow_down_right(self, x1, y1, x2, y2, label=""):
        """L-shaped connector: go down then right, arrow at end."""
        self.line_v(x1, y1, y2)
        self.arrow_right(x1, x2, y2, label)

    def elbow_down_left(self, x1, y1, x2, y2, label=""):
        """L-shaped connector: go down then left, arrow at end."""
        self.line_v(x1, y1, y2)
        self.arrow_left(x1, x2, y2, label)

    def elbow_right_down(self, x1, y1, x2, y2, label=""):
        """L-shaped connector: go right then down, arrow at end."""
        self.line_h(x1, x2, y1)
        self.arrow_down(x2, y1, y2, label)

    def elbow_left_down(self, x1, y1, x2, y2, label=""):
        """L-shaped connector: go left then down, arrow at end."""
        self.line_h(x1, x2, y1)
        self.arrow_down(x2, y1, y2, label)

    def corner_to_arrow(self, x1, y1, x2, y2):
        """Right-angle connector ending in an arrowhead at (x2,y2)."""
        self.line_h(x1, x2, y1)
        self.arrow_down(x2, y1, y2)

    def title_banner(self, cx, cy, w, h, text):
        """Decorative title banner at the top."""
        x, y = cx - w/2, cy - h/2
        box = FancyBboxPatch((x, y), w, h,
                             boxstyle="round,pad=0.4,rounding_size=1.5",
                             facecolor=LIGHT_GOLD, edgecolor=MAROON,
                             linewidth=2.5, zorder=2)
        self.ax.add_patch(box)
        self.ax.text(cx, cy, text, color=DARK_MAROON,
                     fontsize=11, fontweight='bold',
                     ha='center', va='center', multialignment='center', zorder=3)


# ======================================================================
# 1.  STAFF FLOWCHART
# ======================================================================
def generate_staff_flowchart():
    fig, ax = plt.subplots(figsize=(11, 16), dpi=300)
    ax.set_xlim(0, 110)
    ax.set_ylim(0, 160)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')
    fb = FlowchartBuilder(ax, fig)

    # ── Title ────────────────────────────────────────────────────
    fb.title_banner(55, 155, 80, 7,
                    "STAFF ROLE WORKFLOW FLOWCHART\nOperations · Daily Breakdowns · Inquiry Actions")

    # ── Start ────────────────────────────────────────────────────
    fb.terminal(55, 144, 28, 5, "START\nStaff Logs In (role = 'staff')")
    fb.arrow_down(55, 141.5, 138)

    # ── Dashboard ────────────────────────────────────────────────
    fb.process(55, 135, 36, 6,
               "Staff Dashboard\ncanEdit = true · canDelete = false",
               bold=True)
    fb.arrow_down(55, 132, 128)

    # ── Decision: Select Module ──────────────────────────────────
    fb.decision(55, 124, 32, 8, "Select Module?")

    # ════════════════ LEFT BRANCH: Activities & Events ════════════
    fb.line_h(39, 22, 124)   # horizontal from diamond left tip
    fb.arrow_down(22, 124, 118)

    fb.process(22, 114, 28, 7,
               "Create Activity / Event\n(Title, Date, Venue, Category)")
    fb.arrow_down(22, 110.5, 106)

    fb.terminal(22, 102.5, 28, 6,
                "INSTANT PUBLISH\napproval_status = 'approved'\nLive on Public Calendar",
                bg=LIGHT_GREEN, border=GREEN, fontsize=7.5)
    fb.arrow_down(22, 99.5, 95)

    fb.process(22, 91.5, 28, 6,
               "Add Daily Activity Logs\n(Photos, Schedule, Details)")
    fb.arrow_down(22, 88.5, 84)

    fb.decision(22, 80, 30, 8,
                "Director\nFeedback?")

    # Yes → address
    fb.arrow_down(22, 76, 72, "Yes")
    fb.process(22, 68.5, 28, 6,
               "Address Feedback\nRefine event content\n(Event stays live)")
    fb.arrow_down(22, 65.5, 61)

    fb.process(22, 57.5, 28, 6,
               "Save Event Updates\n(No re-approval needed)",
               bg=LIGHT_GREEN, border=GREEN)

    # No → skip to save
    fb.line_h(37, 44, 80)
    fb.line_v(44, 80, 57.5)
    fb.arrow_left(44, 36, 57.5, "No")

    # ════════════════ CENTER BRANCH: Inquiries & Bookings ════════
    fb.arrow_down(55, 120, 116)

    fb.process(55, 112.5, 28, 6,
               "Manage Inquiries\nView requests & turnaround")
    fb.arrow_down(55, 109.5, 105)

    fb.process(55, 101.5, 28, 6,
               "Track Visit Countdown\n(In X days / Tomorrow / Today!)")
    fb.arrow_down(55, 98.5, 94)

    fb.decision(55, 90, 30, 8,
                "Approve or\nDecline?")

    # Left = Approve
    fb.line_h(40, 34, 90)
    fb.arrow_down(34, 90, 83, "Approve")
    fb.process(34, 79.5, 24, 6,
               "Set status = 'approved'\nAuto email to client",
               bg=LIGHT_GREEN, border=GREEN, fontsize=7.5)

    # Right = Decline
    fb.line_h(70, 76, 90)
    fb.arrow_down(76, 90, 83, "Decline")
    fb.process(76, 79.5, 24, 6,
               "Set status = 'declined'\nEmpathetic email sent",
               bg=LIGHT_RED, border=RED, fontsize=7.5)

    # ════════════════ RIGHT BRANCH: News & Grants ════════════════
    fb.line_h(71, 88, 124)
    fb.arrow_down(88, 124, 118)

    fb.process(88, 114, 28, 7,
               "Create News Article\n(Title, Category, Image)")
    fb.arrow_down(88, 110.5, 106)

    fb.process(88, 102.5, 28, 6,
               "Author = 'TTBDO' (fixed)\nSelect Badge (NEW, GRANT...)")
    fb.arrow_down(88, 99.5, 95)

    fb.process(88, 91.5, 28, 6,
               "Publish Article\nLive on News & Research",
               bg=LIGHT_GREEN, border=GREEN)

    # ════════════════ MERGE ALL TO END ════════════════════════════
    merge_y = 50
    end_y = 44

    # Left branch merge
    fb.line_v(22, 54.5, merge_y)
    fb.line_h(22, 55, merge_y)

    # Center-left merge
    fb.line_v(34, 76.5, merge_y)
    fb.line_h(34, 55, merge_y)

    # Center-right merge
    fb.line_v(76, 76.5, merge_y)
    fb.line_h(76, 55, merge_y)

    # Right branch merge
    fb.line_v(88, 88.5, merge_y)
    fb.line_h(88, 55, merge_y)

    fb.arrow_down(55, merge_y, end_y)
    fb.terminal(55, 41, 24, 5, "END\nStaff Session Closed",
                bg=LIGHT_GRAY, border=GRAY, text_color=GRAY)

    plt.tight_layout()
    path = os.path.join(IMG_DIR, "flowchart_staff.png")
    plt.savefig(path, dpi=300, bbox_inches='tight', facecolor='white')
    plt.close()
    return path


# ======================================================================
# 2.  DIRECTOR FLOWCHART
# ======================================================================
def generate_director_flowchart():
    fig, ax = plt.subplots(figsize=(11, 16), dpi=300)
    ax.set_xlim(0, 110)
    ax.set_ylim(0, 160)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')
    fb = FlowchartBuilder(ax, fig)

    # ── Title ────────────────────────────────────────────────────
    fb.title_banner(55, 155, 80, 7,
                    "DIRECTOR ROLE WORKFLOW FLOWCHART\nExecutive Oversight · Quality Review · Strategic Guidance")

    # ── Start ────────────────────────────────────────────────────
    fb.terminal(55, 144, 30, 5, "START\nDirector Logs In (role = 'director')")
    fb.arrow_down(55, 141.5, 138)

    # ── Dashboard ────────────────────────────────────────────────
    fb.process(55, 135, 42, 6,
               "Director Review Dashboard\ncanReview = true · canEdit = false · canDelete = false",
               bold=True)
    fb.arrow_down(55, 132, 128)

    # ── Decision: Select Area ────────────────────────────────────
    fb.decision(55, 124, 34, 8, "Select Review\nArea?")

    # ════════════════ LEFT BRANCH: Activities Review ═════════════
    fb.line_h(38, 25, 124)
    fb.arrow_down(25, 124, 118)

    fb.process(25, 114, 30, 7,
               "Browse Activities Calendar\nInspect published events\n& daily breakdowns")
    fb.arrow_down(25, 110.5, 106)

    fb.decision(25, 102, 32, 8,
                "Needs\nEnhancement?")

    # Yes → open feedback modal
    fb.arrow_down(25, 98, 93, "Yes")
    fb.process(25, 89.5, 30, 6,
               "Open Feedback Modal\nEnter review notes\n(director_comments)")
    fb.arrow_down(25, 86.5, 82)

    fb.process(25, 78.5, 30, 6,
               "Notify Staff & Admin\n(In-system notification)\nEvent stays published",
               bg=LIGHT_GREEN, border=GREEN, fontsize=7.5)

    # No → satisfactory
    fb.line_h(41, 50, 102)
    fb.arrow_down(50, 102, 93, "No")
    fb.process(50, 89.5, 24, 6,
               "No Action Needed\nEvent is satisfactory",
               bg=LIGHT_GREEN, border=GREEN, fontsize=8)

    # ════════════════ RIGHT BRANCH: Inquiry Review ═══════════════
    fb.line_h(72, 85, 124)
    fb.arrow_down(85, 124, 118)

    fb.process(85, 114, 30, 7,
               "Review Client Inquiries\nExamine topic, institution,\nscheduled visit dates")
    fb.arrow_down(85, 110.5, 106)

    fb.decision(85, 102, 32, 8,
                "Aligns with\nTTBDO Thrust?")

    # Yes → endorse
    fb.arrow_down(85, 98, 93, "Yes")
    fb.process(85, 89.5, 30, 6,
               "Mark 'reviewed' (Endorse)\nSubmit recommendation\nto Staff & Admin")

    # No → request revision
    fb.line_h(69, 60, 102)
    fb.arrow_down(60, 102, 93, "No")
    fb.process(60, 89.5, 24, 6,
               "Mark 'rejected'\nRequest revision\nfrom applicant",
               bg=LIGHT_RED, border=RED, fontsize=7.5)

    # Downstream notifications
    fb.arrow_down(85, 86.5, 82)
    fb.process(85, 78.5, 30, 6,
               "Notify Staff & Admin\nStaff coordinates\nAdmin oversees",
               bg=LIGHT_GREEN, border=GREEN, fontsize=7.5)

    # ════════════════ MERGE ALL TO END ════════════════════════════
    merge_y = 68
    end_y = 62

    fb.line_v(25, 75.5, merge_y)
    fb.line_h(25, 55, merge_y)

    fb.line_v(50, 86.5, merge_y)
    fb.line_h(50, 55, merge_y)

    fb.line_v(60, 86.5, merge_y)
    fb.line_h(60, 55, merge_y)

    fb.line_v(85, 75.5, merge_y)
    fb.line_h(85, 55, merge_y)

    fb.arrow_down(55, merge_y, end_y)
    fb.terminal(55, 59, 24, 5, "END\nDirector Session Closed",
                bg=LIGHT_GRAY, border=GRAY, text_color=GRAY)

    plt.tight_layout()
    path = os.path.join(IMG_DIR, "flowchart_director.png")
    plt.savefig(path, dpi=300, bbox_inches='tight', facecolor='white')
    plt.close()
    return path


# ======================================================================
# 3.  ADMIN FLOWCHART
# ======================================================================
def generate_admin_flowchart():
    fig, ax = plt.subplots(figsize=(11, 18), dpi=300)
    ax.set_xlim(0, 110)
    ax.set_ylim(0, 180)
    ax.axis('off')
    fig.patch.set_facecolor('#FFFFFF')
    fb = FlowchartBuilder(ax, fig)

    # ── Title ────────────────────────────────────────────────────
    fb.title_banner(55, 175, 80, 7,
                    "ADMINISTRATOR ROLE WORKFLOW FLOWCHART\nGovernance · Approvals · Content Corrections · Deletions")

    # ── Start ────────────────────────────────────────────────────
    fb.terminal(55, 164, 28, 5, "START\nAdmin Logs In (role = 'admin')")
    fb.arrow_down(55, 161.5, 158)

    # ── Dashboard ────────────────────────────────────────────────
    fb.process(55, 155, 50, 6,
               "Admin Governance Dashboard\ncanEdit · canReview · canApprove · canDelete = ALL TRUE",
               bold=True)
    fb.arrow_down(55, 152, 148)

    # ── Decision: Select Area ────────────────────────────────────
    fb.decision(55, 144, 34, 8, "Select Governance\nArea?")

    # ════════════════ LEFT BRANCH: Content Oversight ═════════════
    fb.line_h(38, 20, 144)
    fb.arrow_down(20, 144, 138)

    fb.process(20, 134.5, 28, 6,
               "Review All Published\nEvents, Daily Logs\n& News Articles")
    fb.arrow_down(20, 131.5, 127)

    fb.decision(20, 123, 30, 8,
                "Correction\nNeeded?")

    # Yes → Correct
    fb.arrow_down(20, 119, 114, "Yes")

    fb.decision(20, 110, 28, 8,
                "Correct or\nDelete?")

    # Left of sub-decision: Edit
    fb.line_h(6, 2, 110)
    fb.arrow_down(2, 110, 103, "Correct")
    fb.process(10, 99.5, 20, 6,
               "Edit Content\nFix titles, dates,\nvenues",
               fontsize=7.5)

    # Right of sub-decision: Delete
    fb.line_h(34, 38, 110)
    fb.arrow_down(38, 110, 103, "Delete")
    fb.process(38, 99.5, 20, 6,
               "Permanent Delete\n(canDelete = true)\nPurge record",
               bg=LIGHT_RED, border=RED, fontsize=7.5)

    # No correction → skip
    fb.line_h(35, 48, 123)
    fb.line_v(48, 123, 92)
    fb.ax.text(48 + 1.5, 118, "No", fontsize=7.5, fontweight='bold',
               color=MAROON, ha='left', va='center',
               bbox=dict(boxstyle="round,pad=0.15", fc=LABEL_BG, ec="none", alpha=0.95),
               zorder=4)

    # ════════════════ CENTER BRANCH: Inquiry Governance ══════════
    fb.arrow_down(55, 140, 136)

    fb.process(55, 132.5, 28, 6,
               "Review Inquiries\nPending & Director-Reviewed\nBooking Requests")
    fb.arrow_down(55, 129.5, 125)

    fb.process(55, 121.5, 28, 6,
               "Staff Turnaround Monitor\nTrack response days\n& visit countdown")
    fb.arrow_down(55, 118.5, 114)

    fb.decision(55, 110, 30, 8,
                "Approve\nBooking?")

    # Yes → approve
    fb.arrow_down(55, 106, 101, "Yes")
    fb.process(55, 97.5, 28, 6,
               "Official Approval\napproved_by = admin→id\nEmail sent to client",
               bg=LIGHT_GREEN, border=GREEN, fontsize=7.5, bold=True)

    # No → keep in review
    fb.line_h(70, 76, 110)
    fb.arrow_down(76, 110, 101, "No")
    fb.process(76, 97.5, 20, 6,
               "Keep In Review\nor Decline\n(email to client)",
               bg=LIGHT_RED, border=RED, fontsize=7.5)

    # ════════════════ RIGHT BRANCH: Site Settings ════════════════
    fb.line_h(72, 90, 144)
    fb.arrow_down(90, 144, 138)

    fb.process(90, 134.5, 26, 6,
               "Site Settings\n& Platform Config")
    fb.arrow_down(90, 131.5, 127)

    fb.process(90, 123.5, 26, 6,
               "Update Hero Banner,\nOffice Contacts,\nSocial Media Links")
    fb.arrow_down(90, 120.5, 116)

    fb.process(90, 112.5, 26, 6,
               "Audit Notifications\nView feedback logs\n& role activities")

    # ════════════════ MERGE ALL TO END ════════════════════════════
    merge_y = 86
    end_y = 80

    # Left sub-branches merge
    fb.line_v(10, 96.5, merge_y)
    fb.line_h(10, 55, merge_y)

    fb.line_v(38, 96.5, merge_y)
    fb.line_h(38, 55, merge_y)

    # "No" correction path merge
    fb.line_v(48, 92, merge_y)
    fb.line_h(48, 55, merge_y)

    # Center approve merge
    fb.line_v(55, 94.5, merge_y)

    # Center decline merge
    fb.line_v(76, 94.5, merge_y)
    fb.line_h(76, 55, merge_y)

    # Right branch merge
    fb.line_v(90, 109.5, merge_y)
    fb.line_h(90, 55, merge_y)

    fb.arrow_down(55, merge_y, end_y)
    fb.terminal(55, 77, 24, 5, "END\nAdmin Session Closed",
                bg=LIGHT_GRAY, border=GRAY, text_color=GRAY)

    plt.tight_layout()
    path = os.path.join(IMG_DIR, "flowchart_admin.png")
    plt.savefig(path, dpi=300, bbox_inches='tight', facecolor='white')
    plt.close()
    return path


# ── Generate all 3 images ────────────────────────────────────────────
p1 = generate_staff_flowchart()
p2 = generate_director_flowchart()
p3 = generate_admin_flowchart()
print("Images created successfully:", p1, p2, p3)


# ======================================================================
# 4.  BUILD THE WORD DOCUMENT
# ======================================================================
doc = Document()

for s in doc.sections:
    s.top_margin    = Inches(1.0)
    s.bottom_margin = Inches(1.0)
    s.left_margin   = Inches(1.0)
    s.right_margin  = Inches(1.0)

def set_cell_background(cell, fill_hex):
    tcPr = cell._tc.get_or_add_tcPr()
    tcPr.append(parse_xml(f'<w:shd {nsdecls("w")} w:fill="{fill_hex}"/>'))

def set_cell_margins(cell, top=100, bottom=100, left=150, right=150):
    tcPr = cell._tc.get_or_add_tcPr()
    tcMar = parse_xml(
        f'<w:tcMar {nsdecls("w")}>'
        f'<w:top w:w="{top}" w:type="dxa"/>'
        f'<w:bottom w:w="{bottom}" w:type="dxa"/>'
        f'<w:left w:w="{left}" w:type="dxa"/>'
        f'<w:right w:w="{right}" w:type="dxa"/>'
        f'</w:tcMar>')
    tcPr.append(tcMar)

def add_callout(doc, title, text, bg_hex="FDFBF7", border_hex="7B1113"):
    table = doc.add_table(rows=1, cols=1)
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    cell = table.cell(0, 0)
    cell.width = Inches(6.5)
    set_cell_background(cell, bg_hex)
    set_cell_margins(cell, top=140, bottom=140, left=200, right=200)
    tcPr = cell._tc.get_or_add_tcPr()
    borders = parse_xml(
        f'<w:tcBorders {nsdecls("w")}>'
        f'<w:left w:val="single" w:sz="24" w:space="0" w:color="{border_hex}"/>'
        f'<w:top w:val="none"/><w:right w:val="none"/><w:bottom w:val="none"/>'
        f'</w:tcBorders>')
    tcPr.append(borders)
    p = cell.paragraphs[0]
    p.paragraph_format.space_before = Pt(0)
    p.paragraph_format.space_after = Pt(2)
    run_t = p.add_run(title + "\n")
    run_t.font.name = 'Calibri'
    run_t.font.size = Pt(10.5)
    run_t.font.bold = True
    run_t.font.color.rgb = RGBColor(123, 17, 19)
    run_body = p.add_run(text)
    run_body.font.name = 'Calibri'
    run_body.font.size = Pt(9.5)
    run_body.font.color.rgb = RGBColor(55, 65, 81)
    doc.add_paragraph().paragraph_format.space_after = Pt(6)

# ── Title Page ───────────────────────────────────────────────────────
title_p = doc.add_paragraph()
title_p.paragraph_format.space_before = Pt(0)
title_p.paragraph_format.space_after = Pt(4)
title_run = title_p.add_run(
    "UNIVERSITY OF THE PHILIPPINES CEBU\n"
    "TECHNOLOGY TRANSFER & BUSINESS DEVELOPMENT OFFICE")
title_run.font.name = 'Calibri'
title_run.font.size = Pt(11)
title_run.font.bold = True
title_run.font.color.rgb = RGBColor(123, 17, 19)

sub_p = doc.add_paragraph()
sub_p.paragraph_format.space_before = Pt(2)
sub_p.paragraph_format.space_after = Pt(8)
sub_run = sub_p.add_run("System Role Workflows & Operational Flowcharts Specification")
sub_run.font.name = 'Calibri'
sub_run.font.size = Pt(20)
sub_run.font.bold = True
sub_run.font.color.rgb = RGBColor(31, 41, 55)

meta_p = doc.add_paragraph()
meta_p.paragraph_format.space_before = Pt(0)
meta_p.paragraph_format.space_after = Pt(16)
meta_run = meta_p.add_run(
    "Document Scope: Role-Based Access Control (RBAC), Governance, Operations & Quality Review\n"
    "Target Audience: Faculty, Project Supervisors, Interns, and Developers\n"
    "Platform: Laravel 11 MVC Platform (UP Cebu TTBDO Portal)")
meta_run.font.name = 'Calibri'
meta_run.font.size = Pt(9.5)
meta_run.font.color.rgb = RGBColor(107, 114, 128)

add_callout(doc, "Executive Summary",
    "This document formalizes the tripartite governance model implemented within the UP Cebu TTBDO web platform. "
    "The system clearly delineates operational execution, executive oversight, and administrative governance among three primary roles: "
    "Staff Member, Director, and Administrator. Each role possesses distinct permissions, operational boundaries, and workflows "
    "ensuring agility in daily content publishing while upholding university quality standards and audit controls.")

# ── Permission Matrix ────────────────────────────────────────────────
doc.add_heading("1. Role Authority & Permission Matrix", level=2)
matrix_p = doc.add_paragraph(
    "The following matrix summarizes the precise permissions granted to each user role "
    "within the platform's authentication guard (admins):")
matrix_p.paragraph_format.space_after = Pt(8)

table = doc.add_table(rows=7, cols=4)
table.alignment = WD_TABLE_ALIGNMENT.CENTER
headers = ["Functional Capability", "Staff Role", "Director Role", "Administrator Role"]
data = [
    ["Direct Content Authoring (Events, Daily Logs, News)",
     "YES (Instant Publish)", "NO (Read & Review Only)", "YES (Full Authority)"],
    ["Public Calendar Immediate Visibility",
     "YES (approval_status = approved)", "YES (Can view live)", "YES (Can view live)"],
    ["Quality Feedback Comments (director_comments)",
     "NO (Addresses feedback)", "YES (canReview = true)", "YES (canReview = true)"],
    ["Official Inquiry Approval Authority",
     "YES (Can coordinate)", "NO (Strategic review only)", "YES (canApprove = true)"],
    ["Inquiry Turnaround Tracking (Days)",
     "YES", "YES", "YES"],
    ["Content & Record Permanent Deletion",
     "NO (canDelete = false)", "NO (canDelete = false)", "YES (canDelete = true)"],
]

for col_idx, h in enumerate(headers):
    cell = table.cell(0, col_idx)
    cell.paragraphs[0].text = h
    cell.paragraphs[0].runs[0].font.bold = True
    cell.paragraphs[0].runs[0].font.size = Pt(9.5)
    cell.paragraphs[0].runs[0].font.color.rgb = RGBColor(255, 255, 255)
    set_cell_background(cell, "7B1113")
    set_cell_margins(cell, top=120, bottom=120, left=120, right=120)

for row_idx, row_data in enumerate(data, start=1):
    bg_color = "F9FAFB" if row_idx % 2 == 1 else "FFFFFF"
    for col_idx, text in enumerate(row_data):
        cell = table.cell(row_idx, col_idx)
        cell.paragraphs[0].text = text
        cell.paragraphs[0].runs[0].font.size = Pt(9)
        if col_idx == 0:
            cell.paragraphs[0].runs[0].font.bold = True
        set_cell_background(cell, bg_color)
        set_cell_margins(cell, top=100, bottom=100, left=120, right=120)

doc.add_paragraph().paragraph_format.space_after = Pt(14)

# ── Section 2: Staff ─────────────────────────────────────────────────
doc.add_page_break()
doc.add_heading("2. Staff Member Role: Operational Execution & Instant Publishing", level=1)

p_staff = doc.add_paragraph(
    "The Staff role constitutes the operational backbone of the UP Cebu TTBDO platform. "
    "Staff members manage the day-to-day scheduling of visits, incubation activities, consultations, and research announcements. "
    "To eliminate bureaucratic delays, activities created by Staff publish immediately to the live public calendar without requiring an approval waiting period.")
p_staff.paragraph_format.space_after = Pt(8)

add_callout(doc, "Key Staff Responsibilities",
    "• Create and manage activities, study tours, university visits, and workshops with instant public publication.\n"
    "• Author daily activity logs (photos, descriptions, chronological timestamps) for multi-day events.\n"
    "• Review incoming consultation inquiries, track response turnaround time (by calendar days), and monitor visit countdowns.\n"
    "• Action bookings by approving or declining (triggering automated branded email notices to clients).\n"
    "• Observe and address constructive feedback left by the Director on live published events.\n"
    "• Post news articles and grant calls with standardized metadata (author fixed strictly to TTBDO).")

doc.add_heading("2.1 Staff Role Flowchart", level=2)
doc.add_picture(p1, width=Inches(6.4))
doc.add_paragraph().paragraph_format.space_after = Pt(8)

doc.add_heading("2.2 Step-by-Step Staff Process Walkthrough", level=2)
steps_staff = [
    ("Step 1: Authentication & Dashboard",
     "Staff logs in via /admin/login. The system verifies credentials and routes to the Staff Operations Dashboard, displaying real-time metrics for live activities, pending inquiries, and feedback notifications."),
    ("Step 2: Module Selection",
     "Staff chooses among three operational modules: (A) Activities & Events, (B) Inquiries & Bookings, or (C) News & Grants."),
    ("Step 3A: Event Scheduling & Instant Publishing",
     "Staff enters event details (Title, Start/End Date, Venue, Category). Upon submission, the event is immediately assigned approval_status = 'approved' and appears on the public innovation calendar."),
    ("Step 3B: Daily Breakdowns & Documentation",
     "Staff attaches chronological logs (event_logs) containing daily summaries, speaker notes, and photo uploads for multi-day events (e.g. university visits, summits)."),
    ("Step 3C: Addressing Director Feedback",
     "When the Director submits quality guidance, the live event displays the director_comments. Staff reads the note, makes the recommended refinements (e.g. adding speaker bio), and saves. The event stays continuously live."),
    ("Step 3D: Inquiry Management & Turnaround Tracking",
     "Staff reviews incoming booking requests. The system calculates turnaround in calendar days (0 days if actioned same day). If scheduled visit dates exist, a live countdown badge (In X days, Tomorrow, Today!) assists with preparation."),
    ("Step 3E: Booking Actions & Notifications",
     "Staff assigns internal coordination notes (admin_notes). Approving or declining sends an official university notification email to the client with their organization name included."),
]

for title, desc in steps_staff:
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(3)
    p.paragraph_format.space_after = Pt(4)
    r1 = p.add_run(f"• {title}: ")
    r1.bold = True
    r1.font.color.rgb = RGBColor(123, 17, 19)
    r2 = p.add_run(desc)
    r2.font.color.rgb = RGBColor(55, 65, 81)

# ── Section 3: Director ──────────────────────────────────────────────
doc.add_page_break()
doc.add_heading("3. Director Role: Executive Oversight & Quality Review", level=1)

p_dir = doc.add_paragraph(
    "The Director role represents executive governance and quality assurance. "
    "Rather than becoming a bottleneck through mandatory pre-publication sign-offs, the Director acts as an active observer. "
    "The Director inspects live published content and leaves structured recommendations to maintain the university's institutional standards.")
p_dir.paragraph_format.space_after = Pt(8)

add_callout(doc, "Key Director Responsibilities",
    "• Executive oversight across all published events, incubation tracks, and daily photo documentations.\n"
    "• Submit non-destructive quality guidance and suggestions via the Review Feedback modal (director_comments).\n"
    "• Strategically evaluate incoming technology transfer, patent, and licensing proposals (reviewed, rejected/revision, or in_review).\n"
    "• Automatic dispatch of in-system notifications to Staff and Admin upon feedback submission.\n"
    "• Non-mutating observer pattern: Cannot directly alter staff-authored content or delete records, preserving operational flow.")

doc.add_heading("3.1 Director Role Flowchart", level=2)
doc.add_picture(p2, width=Inches(6.4))
doc.add_paragraph().paragraph_format.space_after = Pt(8)

doc.add_heading("3.2 Step-by-Step Director Process Walkthrough", level=2)
steps_dir = [
    ("Step 1: Executive Authentication",
     "Director signs in via /admin/login. The guard confirms role = 'director' (canReview = true, canEdit = false, canDelete = false)."),
    ("Step 2: Executive Quality Dashboard",
     "The dashboard highlights high-level activity summaries, incoming partnership proposals, and pending review queues."),
    ("Step 3A: Live Calendar Observation",
     "Director opens the Activities Calendar and inspects live event entries and daily breakdowns posted by Staff."),
    ("Step 3B: Quality Assessment Decision",
     "Director evaluates whether the entry meets university communication standards: (A) If satisfactory, no action needed; (B) If adjustments are desired, Director opens the Quality Feedback Modal."),
    ("Step 3C: Submitting Feedback Comments",
     "Director enters feedback notes into director_comments. Upon saving, the event remains live on the public site while automatically alerting Staff and Admin in the system."),
    ("Step 3D: Strategic Inquiry Review",
     "Director inspects client proposals (e.g. patent disclosures or regional incubation partnerships) and submits an executive decision: 'reviewed' (endorse), 'rejected' (request revision), or 'in_review'."),
]

for title, desc in steps_dir:
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(3)
    p.paragraph_format.space_after = Pt(4)
    r1 = p.add_run(f"• {title}: ")
    r1.bold = True
    r1.font.color.rgb = RGBColor(184, 134, 11)
    r2 = p.add_run(desc)
    r2.font.color.rgb = RGBColor(55, 65, 81)

# ── Section 4: Admin ─────────────────────────────────────────────────
doc.add_page_break()
doc.add_heading("4. Administrator Role: System Governance & Maintenance", level=1)

p_admin = doc.add_paragraph(
    "The Administrator role exercises comprehensive governance over the platform. "
    "Admins possess complete operational, review, approval, and administrative rights (canEdit, canReview, canApprove, canDelete). "
    "The Admin acts as the ultimate authority for content corrections, inquiry approvals, audit trail monitoring, and record deletion.")
p_admin.paragraph_format.space_after = Pt(8)

add_callout(doc, "Key Administrator Responsibilities",
    "• Direct content governance: Author, update, or correct any published event, daily log, news article, or calendar entry.\n"
    "• Quality review resolution: Address or clear Director review recommendations once verified.\n"
    "• Sole deletion authority (canDelete = true): Only Administrators can permanently remove events, daily logs, news, or inquiries.\n"
    "• Official booking approvals: Exercise official approval authority over client consultation and facility booking requests.\n"
    "• Operational monitoring: Track staff response turnaround times (0 days, 1 day, etc.) and visit countdowns.\n"
    "• System settings maintenance: Configure campus contact details, social media links, hero banner copy, and notification logs.")

doc.add_heading("4.1 Administrator Role Flowchart", level=2)
doc.add_picture(p3, width=Inches(6.4))
doc.add_paragraph().paragraph_format.space_after = Pt(8)

doc.add_heading("4.2 Step-by-Step Administrator Process Walkthrough", level=2)
steps_admin = [
    ("Step 1: Admin Authentication",
     "Administrator logs in via /admin/login. Guard confirms role = 'admin' with full permissions across all gates."),
    ("Step 2: Governance Dashboard",
     "The dashboard displays full audit metrics: pending reviews, turnaround performance, live activities, news, and system activity logs."),
    ("Step 3A: Content Governance & Corrections",
     "Admin reviews live publications. If a typo, incorrect date, or venue error occurs, Admin directly edits and updates the record."),
    ("Step 3B: Permanent Record Deletion",
     "If a duplicated, test, or obsolete record is identified, only the Administrator has the authority to execute permanent deletion (destroy)."),
    ("Step 3C: Official Inquiry Approvals",
     "Admin reviews inquiries endorsed by the Director or coordinated by Staff. Admin executes final approval (approved_by, approved_at), triggering confirmation emails."),
    ("Step 3D: Performance & Visit Countdown Monitoring",
     "Admin monitors how many calendar days elapsed before staff actioned bookings and oversees upcoming visit schedules (In X days, Tomorrow, Today!)."),
    ("Step 3E: Site Configuration",
     "Admin maintains platform-wide settings (header contacts, footer office addresses, banner texts, and system audit trails)."),
]

for title, desc in steps_admin:
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(3)
    p.paragraph_format.space_after = Pt(4)
    r1 = p.add_run(f"• {title}: ")
    r1.bold = True
    r1.font.color.rgb = RGBColor(21, 128, 61)
    r2 = p.add_run(desc)
    r2.font.color.rgb = RGBColor(55, 65, 81)

# ── Section 5: Tripartite Collaboration ──────────────────────────────
doc.add_page_break()
doc.add_heading("5. Tripartite Collaboration Lifecycle (End-to-End)", level=1)

p_collab = doc.add_paragraph(
    "The power of the UP Cebu TTBDO architecture lies in how the three roles "
    "seamlessly collaborate across an activity's lifecycle without deadlocks:")
p_collab.paragraph_format.space_after = Pt(8)

table_c = doc.add_table(rows=5, cols=3)
table_c.alignment = WD_TABLE_ALIGNMENT.CENTER
c_headers = ["Phase", "Responsible Role", "Action & Architectural Impact"]
c_data = [
    ["1. Inception & Publishing", "Staff Member",
     "Staff creates the event or booking. Event is immediately assigned 'approved' and appears on public calendar. No bottleneck."],
    ["2. Quality Review", "Director",
     "Director inspects the live event and enters feedback notes in director_comments. Event remains live; in-system alert notifies staff."],
    ["3. Refinement & Resolution", "Staff / Admin",
     "Staff reviews the Director's feedback and updates the event copy or attaches daily photos. Event stays continuously updated."],
    ["4. Governance & Audit", "Administrator",
     "Admin oversees turnaround metrics, approves client bookings, resolves any governance flags, and archives completed records."],
]

for col_idx, h in enumerate(c_headers):
    cell = table_c.cell(0, col_idx)
    cell.paragraphs[0].text = h
    cell.paragraphs[0].runs[0].font.bold = True
    cell.paragraphs[0].runs[0].font.size = Pt(9.5)
    cell.paragraphs[0].runs[0].font.color.rgb = RGBColor(255, 255, 255)
    set_cell_background(cell, "7B1113")
    set_cell_margins(cell, top=120, bottom=120, left=120, right=120)

for row_idx, row_data in enumerate(c_data, start=1):
    bg_color = "F9FAFB" if row_idx % 2 == 1 else "FFFFFF"
    for col_idx, text in enumerate(row_data):
        cell = table_c.cell(row_idx, col_idx)
        cell.paragraphs[0].text = text
        cell.paragraphs[0].runs[0].font.size = Pt(9)
        if col_idx == 0:
            cell.paragraphs[0].runs[0].font.bold = True
        set_cell_background(cell, bg_color)
        set_cell_margins(cell, top=100, bottom=100, left=120, right=120)

doc.add_paragraph().paragraph_format.space_after = Pt(14)

add_callout(doc, "Conclusion & Best Practices",
    "By maintaining these distinct boundaries, the UP Cebu TTBDO platform ensures:\n"
    "1. Agility: Staff can immediately publish visits and announcements without waiting for approval queues.\n"
    "2. Quality: The Director can guide, review, and enhance institutional standards in a non-blocking observer pattern.\n"
    "3. Integrity: The Administrator retains ultimate governance authority to approve, correct, or delete records.")

# ── Save ─────────────────────────────────────────────────────────────
DOCX_PATH = os.path.join(OUT_DIR, "UP_Cebu_TTBDO_Role_Flowcharts.docx")
doc.save(DOCX_PATH)
print("DOCX successfully generated at:", DOCX_PATH)
