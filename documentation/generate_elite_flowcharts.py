"""
UP Cebu TTBDO – Elite Role Flowchart Architect
Generates mathematically validated, zero-overlap, strictly orthogonal flowcharts
for Staff, Director, and Administrator roles.

Outputs:
  • High-resolution PNG (300 DPI) in documentation/assets/
  • Editable SVG in documentation/assets/
  • Mermaid (.mmd) definitions in documentation/assets/
  • Compiled Word Document: documentation/UP_Cebu_TTBDO_Role_Flowcharts_v3.docx
"""

import os
import textwrap
import matplotlib
matplotlib.use('Agg')
import matplotlib.pyplot as plt
import matplotlib.patches as patches
from matplotlib.patches import Ellipse, Polygon, FancyBboxPatch, Rectangle
from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.oxml import parse_xml
from docx.oxml.ns import nsdecls

# ── Directories ──────────────────────────────────────────────────────
OUT_DIR = r"c:\xampp\htdocs\up_cebu\documentation"
IMG_DIR = os.path.join(OUT_DIR, "assets")
os.makedirs(IMG_DIR, exist_ok=True)

# ── Subtle Professional Palette ──────────────────────────────────────
MAROON       = "#7B1113"
DARK_MAROON  = "#4A0A0B"
GOLD         = "#B4830B"
LIGHT_GOLD   = "#FEF9EC"
GREEN        = "#166534"
LIGHT_GREEN  = "#ECFDF5"
BLUE         = "#1E40AF"
LIGHT_BLUE   = "#EFF6FF"
RED          = "#991B1B"
LIGHT_RED    = "#FEF2F2"
SLATE        = "#334155"
LIGHT_SLATE  = "#F8FAFC"
PURPLE       = "#6B21A8"
LIGHT_PURPLE = "#FAF5FF"
ARROW_COLOR  = "#1E293B"


def _wrap(text, width):
    lines = text.split("\n")
    out = []
    for line in lines:
        out.extend(textwrap.wrap(line, width) if len(line) > width else [line])
    return "\n".join(out)


class FlowchartCanvas:
    """Grid-based, orthogonal flowchart renderer with built-in geometric
    collision and line-crossing validation."""

    def __init__(self, width, height, figsize, title, subtitle):
        self.width = width
        self.height = height
        self.fig, self.ax = plt.subplots(figsize=figsize, dpi=300)
        self.ax.set_xlim(0, width)
        self.ax.set_ylim(0, height)
        self.ax.axis("off")
        self.fig.patch.set_facecolor("#FFFFFF")
        self.nodes = {}   # id -> (cx, cy, w, h, kind)
        self.edges = []   # list of (pts, src_id, dst_id, label)

        # Title Banner
        bx, by, bw, bh = width / 2, height - 3.8, width * 0.68, 5.8
        banner = FancyBboxPatch(
            (bx - bw / 2, by - bh / 2), bw, bh,
            boxstyle="round,pad=0.3,rounding_size=1.2",
            facecolor=LIGHT_GOLD, edgecolor=MAROON, linewidth=2.0, zorder=2
        )
        self.ax.add_patch(banner)
        self.ax.text(
            bx, by, f"{title}\n{subtitle}",
            color=DARK_MAROON, fontsize=11, fontweight="bold",
            ha="center", va="center", multialignment="center", zorder=3
        )

    # ── Standard Flowchart Symbols ───────────────────────────────────

    def oval(self, nid, cx, cy, w, h, text, bg=LIGHT_GREEN, border=GREEN,
             text_color=SLATE, fontsize=8.5, bold=True, wrap_w=24):
        """Oval: Start / End terminator."""
        shape = Ellipse((cx, cy), w, h, facecolor=bg, edgecolor=border,
                        linewidth=2.0, zorder=2)
        self.ax.add_patch(shape)
        self.ax.text(cx, cy, _wrap(text, wrap_w), color=text_color, fontsize=fontsize,
                     fontweight="bold" if bold else "normal",
                     ha="center", va="center", multialignment="center", zorder=3)
        self.nodes[nid] = (cx, cy, w, h, "oval")

    def rect(self, nid, cx, cy, w, h, text, bg=LIGHT_BLUE, border=BLUE,
             text_color=SLATE, fontsize=8.0, bold=False, wrap_w=24):
        """Rectangle: Process / Operation."""
        shape = Rectangle((cx - w / 2, cy - h / 2), w, h,
                          facecolor=bg, edgecolor=border, linewidth=1.6, zorder=2)
        self.ax.add_patch(shape)
        self.ax.text(cx, cy, _wrap(text, wrap_w), color=text_color, fontsize=fontsize,
                     fontweight="bold" if bold else "normal",
                     ha="center", va="center", multialignment="center", zorder=3)
        self.nodes[nid] = (cx, cy, w, h, "rect")

    def diamond(self, nid, cx, cy, w, h, text, bg=LIGHT_GOLD, border=GOLD,
                text_color=SLATE, fontsize=8.0, wrap_w=16):
        """Diamond: Decision / Condition."""
        pts = [(cx, cy + h / 2), (cx + w / 2, cy), (cx, cy - h / 2), (cx - w / 2, cy)]
        shape = Polygon(pts, closed=True, facecolor=bg, edgecolor=border,
                        linewidth=1.8, zorder=2)
        self.ax.add_patch(shape)
        self.ax.text(cx, cy, _wrap(text, wrap_w), color=text_color, fontsize=fontsize,
                     fontweight="bold", ha="center", va="center",
                     multialignment="center", zorder=3)
        self.nodes[nid] = (cx, cy, w, h, "diamond")

    def io_box(self, nid, cx, cy, w, h, text, bg=LIGHT_PURPLE, border=PURPLE,
               text_color=SLATE, fontsize=8.0, wrap_w=20):
        """Parallelogram: Input / Output."""
        skew = 2.2
        pts = [
            (cx - w / 2 + skew, cy + h / 2),
            (cx + w / 2 + skew, cy + h / 2),
            (cx + w / 2 - skew, cy - h / 2),
            (cx - w / 2 - skew, cy - h / 2),
        ]
        shape = Polygon(pts, closed=True, facecolor=bg, edgecolor=border,
                        linewidth=1.6, zorder=2)
        self.ax.add_patch(shape)
        self.ax.text(cx, cy, _wrap(text, wrap_w), color=text_color, fontsize=fontsize,
                     ha="center", va="center", multialignment="center", zorder=3)
        self.nodes[nid] = (cx, cy, w + 2 * skew, h, "io")

    # ── Port Calculation ─────────────────────────────────────────────

    def port(self, nid, side):
        cx, cy, w, h, kind = self.nodes[nid]
        if kind == "io":
            # w stored includes 2*skew; base box half-width at center y is (w - 4.4)/2
            base_w = w - 4.4
            if side == "top":
                return (cx, cy + h / 2)
            if side == "bottom":
                return (cx, cy - h / 2)
            if side == "left":
                return (cx - base_w / 2, cy)
            if side == "right":
                return (cx + base_w / 2, cy)
        if side == "top":
            return (cx, cy + h / 2)
        if side == "bottom":
            return (cx, cy - h / 2)
        if side == "left":
            return (cx - w / 2, cy)
        if side == "right":
            return (cx + w / 2, cy)
        raise ValueError(f"Unknown side: {side}")

    # ── Strictly Orthogonal Connector ────────────────────────────────

    def connect(self, src_id, src_side, dst_id, dst_side,
                via=None, label="", label_pos=None, label_offset=(0, 0)):
        """Draw an orthogonal polyline from src port -> via waypoints -> dst port,
        ending with a crisp arrowhead at dst port."""
        p_start = self.port(src_id, src_side)
        p_end = self.port(dst_id, dst_side)
        pts = [p_start] + (via if via else []) + [p_end]

        # Enforce 90-degree orthogonality on every segment
        for i in range(len(pts) - 1):
            x1, y1 = pts[i]
            x2, y2 = pts[i + 1]
            if abs(x1 - x2) > 1e-6 and abs(y1 - y2) > 1e-6:
                raise ValueError(
                    f"Non-orthogonal segment in {src_id}->{dst_id}: {pts[i]} -> {pts[i+1]}"
                )

        # Draw all segments except the last as plain lines, and last with arrowhead
        if len(pts) > 2:
            xs = [p[0] for p in pts[:-1]]
            ys = [p[1] for p in pts[:-1]]
            self.ax.plot(xs, ys, color=ARROW_COLOR, lw=1.6,
                         solid_capstyle="butt", solid_joinstyle="miter", zorder=1)

        x_last, y_last = pts[-2]
        x_end, y_end = pts[-1]
        self.ax.annotate(
            "", xy=(x_end, y_end), xytext=(x_last, y_last),
            arrowprops=dict(arrowstyle="-|>", color=ARROW_COLOR,
                            lw=1.6, mutation_scale=13, shrinkA=0, shrinkB=0),
            zorder=1
        )

        if label:
            if label_pos is None:
                lx = (pts[0][0] + pts[1][0]) / 2 + label_offset[0]
                ly = (pts[0][1] + pts[1][1]) / 2 + label_offset[1]
            else:
                lx, ly = label_pos[0] + label_offset[0], label_pos[1] + label_offset[1]
            self.ax.text(
                lx, ly, label, fontsize=7.5, fontweight="bold", color=MAROON,
                ha="center", va="center",
                bbox=dict(boxstyle="round,pad=0.18", fc="#FFFFFF", ec="none", alpha=0.95),
                zorder=4
            )

        self.edges.append((pts, src_id, dst_id, label))

    def draw_legend(self, cx, cy):
        """Draw a compact standard notation legend at the bottom."""
        items = [
            ("Oval = Start / End", "oval", LIGHT_GREEN, GREEN),
            ("Rectangle = Process", "rect", LIGHT_BLUE, BLUE),
            ("Diamond = Decision", "diamond", LIGHT_GOLD, GOLD),
            ("Parallelogram = Input / Output", "io", LIGHT_PURPLE, PURPLE),
        ]
        total_w = self.width * 0.86
        box_w = total_w
        box_h = 5.0
        bg = FancyBboxPatch(
            (cx - box_w / 2, cy - box_h / 2), box_w, box_h,
            boxstyle="round,pad=0.2,rounding_size=0.8",
            facecolor=LIGHT_SLATE, edgecolor="#CBD5E1", linewidth=1.0, zorder=1
        )
        self.ax.add_patch(bg)
        step = box_w / len(items)
        start_x = cx - box_w / 2 + step / 2
        for idx, (lbl, kind, fill, edge) in enumerate(items):
            ix = start_x + idx * step - 8.5
            if kind == "oval":
                self.ax.add_patch(Ellipse((ix, cy), 4.2, 2.2, fc=fill, ec=edge, lw=1.4, zorder=2))
            elif kind == "rect":
                self.ax.add_patch(Rectangle((ix - 2.1, cy - 1.1), 4.2, 2.2, fc=fill, ec=edge, lw=1.4, zorder=2))
            elif kind == "diamond":
                self.ax.add_patch(Polygon([(ix, cy + 1.3), (ix + 2.2, cy), (ix, cy - 1.3), (ix - 2.2, cy)],
                                          closed=True, fc=fill, ec=edge, lw=1.4, zorder=2))
            elif kind == "io":
                self.ax.add_patch(Polygon([(ix - 1.6, cy + 1.1), (ix + 2.4, cy + 1.1),
                                           (ix + 1.6, cy - 1.1), (ix - 2.4, cy - 1.1)],
                                          closed=True, fc=fill, ec=edge, lw=1.4, zorder=2))
            self.ax.text(ix + 3.2, cy, lbl, fontsize=7.5, color=SLATE,
                         ha="left", va="center", fontweight="bold", zorder=3)

    # ── Geometric Validator ──────────────────────────────────────────

    def validate(self):
        """Verify zero node overlaps and zero line-through-node intersections."""
        ids = list(self.nodes.keys())
        # 1. Node-node overlap check
        for i in range(len(ids)):
            for j in range(i + 1, len(ids)):
                a, b = self.nodes[ids[i]], self.nodes[ids[j]]
                ax1, ax2 = a[0] - a[2] / 2, a[0] + a[2] / 2
                ay1, ay2 = a[1] - a[3] / 2, a[1] + a[3] / 2
                bx1, bx2 = b[0] - b[2] / 2, b[0] + b[2] / 2
                by1, by2 = b[1] - b[3] / 2, b[1] + b[3] / 2
                if ax1 < bx2 and ax2 > bx1 and ay1 < by2 and ay2 > by1:
                    raise AssertionError(f"NODE OVERLAP: {ids[i]} and {ids[j]}")

        # 2. Segment-through-node check (for all non-endpoint nodes)
        for pts, src_id, dst_id, _ in self.edges:
            for k in range(len(pts) - 1):
                x1, y1 = pts[k]
                x2, y2 = pts[k + 1]
                sx_min, sx_max = min(x1, x2), max(x1, x2)
                sy_min, sy_max = min(y1, y2), max(y1, y2)
                for nid, (cx, cy, w, h, _) in self.nodes.items():
                    if nid in (src_id, dst_id):
                        continue
                    nx1, nx2 = cx - w / 2, cx + w / 2
                    ny1, ny2 = cy - h / 2, cy + h / 2
                    if sx_max > nx1 and sx_min < nx2 and sy_max > ny1 and sy_min < ny2:
                        raise AssertionError(
                            f"LINE THROUGH NODE: edge {src_id}->{dst_id} segment "
                            f"({x1},{y1})->({x2},{y2}) intersects {nid}"
                        )

    def save(self, base_name):
        self.validate()
        png_path = os.path.join(IMG_DIR, f"{base_name}.png")
        svg_path = os.path.join(IMG_DIR, f"{base_name}.svg")
        plt.tight_layout()
        plt.savefig(png_path, dpi=300, bbox_inches="tight", facecolor="#FFFFFF")
        plt.savefig(svg_path, format="svg", bbox_inches="tight", facecolor="#FFFFFF")
        plt.close(self.fig)
        return png_path, svg_path


# ======================================================================
# 1. STAFF ROLE FLOWCHART
# ======================================================================
def build_staff():
    fc = FlowchartCanvas(
        width=164, height=138, figsize=(14.5, 12.2),
        title="STAFF ROLE WORKFLOW FLOWCHART",
        subtitle="Operational Execution · Instant Publishing · Daily Logs · Inquiry Coordination"
    )

    # Top Spine (x = 82)
    fc.oval("start", 82, 127, 38, 7.5, "START: Staff Logs In\n(/admin/login · role = 'staff')", wrap_w=32)
    fc.rect("dash", 82, 115, 48, 7,
            "Staff Operations Dashboard\nPermissions: canEdit = true | canDelete = false",
            bold=True, wrap_w=44)
    fc.diamond("mod", 82, 101, 34, 10, "Select Operational\nModule?", wrap_w=18)

    fc.connect("start", "bottom", "dash", "top")
    fc.connect("dash", "bottom", "mod", "top")

    # ── LEFT BRANCH (x = 26): Activities & Events ────────────────────
    fc.io_box("act_in", 26, 86, 30, 7,
              "Input Event Details\n(Title, Date, Venue, Category)", wrap_w=26)
    fc.rect("act_pub", 26, 73, 34, 7,
            "Instant Publish to Calendar\n(approval_status = 'approved')",
            bg=LIGHT_GREEN, border=GREEN, bold=True, wrap_w=30)
    fc.rect("act_logs", 26, 60, 34, 7,
            "Manage Daily Activity Logs\n(Add schedules & photos)", wrap_w=28)
    fc.diamond("act_fb", 26, 46, 30, 10, "Director\nFeedback?", wrap_w=14)
    fc.rect("act_fix", 26, 31, 34, 7,
            "Address Feedback & Save\n(Event remains live)",
            bg=LIGHT_GREEN, border=GREEN, wrap_w=28)

    fc.connect("mod", "left", "act_in", "top", via=[(26, 101)],
               label="Activities & Events", label_pos=(46, 103.5))
    fc.connect("act_in", "bottom", "act_pub", "top")
    fc.connect("act_pub", "bottom", "act_logs", "top")
    fc.connect("act_logs", "bottom", "act_fb", "top")
    fc.connect("act_fb", "bottom", "act_fix", "top", label="Yes", label_offset=(3.0, 0))

    # ── CENTER BRANCH (x = 82): Inquiries & Bookings ─────────────────
    fc.rect("inq_view", 82, 86, 36, 7,
            "Review Incoming Inquiries\n(Track turnaround in days)", wrap_w=30)
    fc.rect("inq_cd", 82, 73, 36, 7,
            "Monitor Visit Countdown &\nAdd Internal Admin Notes", wrap_w=28)
    fc.diamond("inq_dec", 82, 58, 30, 10, "Approve or\nDecline?", wrap_w=14)

    # Approve sub-branch (x = 64)
    fc.rect("inq_app", 64, 42, 24, 7,
            "Set Status = 'approved'\nLog approved_by",
            bg=LIGHT_GREEN, border=GREEN, wrap_w=22)
    fc.io_box("inq_app_em", 64, 29, 22, 6.5,
              "Send Approval Email\nto Client",
              bg=LIGHT_GREEN, border=GREEN, wrap_w=20)

    # Decline sub-branch (x = 100)
    fc.rect("inq_dec_st", 100, 42, 24, 7,
            "Set Status = 'declined'\nLog responded_at",
            bg=LIGHT_RED, border=RED, wrap_w=22)
    fc.io_box("inq_dec_em", 100, 29, 22, 6.5,
              "Send Empathetic\nDecline Email",
              bg=LIGHT_RED, border=RED, wrap_w=20)

    fc.connect("mod", "bottom", "inq_view", "top",
               label="Inquiries", label_pos=(87.5, 93))
    fc.connect("inq_view", "bottom", "inq_cd", "top")
    fc.connect("inq_cd", "bottom", "inq_dec", "top")
    fc.connect("inq_dec", "left", "inq_app", "top", via=[(64, 58)],
               label="Approve", label_pos=(64, 60.5))
    fc.connect("inq_app", "bottom", "inq_app_em", "top")
    fc.connect("inq_dec", "right", "inq_dec_st", "top", via=[(100, 58)],
               label="Decline", label_pos=(100, 60.5))
    fc.connect("inq_dec_st", "bottom", "inq_dec_em", "top")

    # ── RIGHT BRANCH (x = 138): News & Grants ────────────────────────
    fc.io_box("news_in", 138, 86, 30, 7,
              "Input News / Grant Call\n(Title, Summary, Image)", wrap_w=26)
    fc.rect("news_meta", 138, 73, 34, 7,
            "Set Author = 'TTBDO' (Fixed)\n& Select Badge Label", wrap_w=28)
    fc.rect("news_pub", 138, 60, 34, 7,
            "Publish Article Live\n(News & Research Highlights)",
            bg=LIGHT_GREEN, border=GREEN, wrap_w=28)

    fc.connect("mod", "right", "news_in", "top", via=[(138, 101)],
               label="News & Grants", label_pos=(118, 103.5))
    fc.connect("news_in", "bottom", "news_meta", "top")
    fc.connect("news_meta", "bottom", "news_pub", "top")

    # ── END & MERGE RAIL (y = 20) ────────────────────────────────────
    fc.oval("end", 82, 12, 30, 6, "END: Staff Session Closed",
            bg=LIGHT_SLATE, border=SLATE)

    merge_y = 20
    # Left Yes -> merge
    fc.connect("act_fix", "bottom", "end", "top", via=[(26, merge_y), (82, merge_y)])
    # Left No -> external bypass at x=47 -> merge
    fc.connect("act_fb", "right", "end", "top",
               via=[(47, 46), (47, merge_y), (82, merge_y)],
               label="No", label_pos=(44, 48.5))
    # Center Approve -> merge
    fc.connect("inq_app_em", "bottom", "end", "top", via=[(64, merge_y), (82, merge_y)])
    # Center Decline -> merge
    fc.connect("inq_dec_em", "bottom", "end", "top", via=[(100, merge_y), (82, merge_y)])
    # Right News -> merge
    fc.connect("news_pub", "bottom", "end", "top", via=[(138, merge_y), (82, merge_y)])

    fc.draw_legend(82, 4)
    return fc.save("flowchart_staff")


# ======================================================================
# 2. DIRECTOR ROLE FLOWCHART
# ======================================================================
def build_director():
    fc = FlowchartCanvas(
        width=152, height=130, figsize=(13.5, 11.5),
        title="DIRECTOR ROLE WORKFLOW FLOWCHART",
        subtitle="Executive Oversight · Non-Destructive Quality Review · Strategic Inquiry Evaluation"
    )

    # Top Spine (x = 76)
    fc.oval("start", 76, 119, 40, 7.5, "START: Director Logs In\n(/admin/login · role = 'director')", wrap_w=34)
    fc.rect("dash", 76, 107, 58, 7,
            "Director Quality Review Dashboard\nObserver: canReview = true | canEdit = false | canDelete = false",
            bold=True, wrap_w=54)
    fc.diamond("area", 76, 93, 34, 10, "Select Review\nArea?", wrap_w=16)

    fc.connect("start", "bottom", "dash", "top")
    fc.connect("dash", "bottom", "area", "top")

    # ── LEFT BRANCH (x = 34): Live Activities Review ─────────────────
    fc.rect("dir_cal", 34, 78, 38, 7,
            "Browse Live Activities Calendar\nInspect Events & Daily Logs", wrap_w=32)
    fc.diamond("dir_qual", 34, 63, 34, 10, "Enhancements\nNeeded?", wrap_w=16)

    # Yes (x = 20)
    fc.io_box("dir_fb", 20, 46, 26, 7,
              "Input Feedback Notes\n(director_comments)", wrap_w=24)
    fc.io_box("dir_notif_ev", 20, 32, 26, 7,
              "Send In-System Alert to\nStaff & Admin (Stays Live)",
              bg=LIGHT_GREEN, border=GREEN, wrap_w=24)

    # No (x = 54)
    fc.rect("dir_ok", 54, 46, 24, 7,
            "No Action Needed\nEvent Meets Standards",
            bg=LIGHT_GREEN, border=GREEN, wrap_w=22)

    fc.connect("area", "left", "dir_cal", "top", via=[(34, 93)],
               label="Activities Calendar", label_pos=(50, 95.5))
    fc.connect("dir_cal", "bottom", "dir_qual", "top")
    fc.connect("dir_qual", "left", "dir_fb", "top", via=[(20, 63)],
               label="Yes", label_pos=(17, 65.5))
    fc.connect("dir_fb", "bottom", "dir_notif_ev", "top")
    fc.connect("dir_qual", "right", "dir_ok", "top", via=[(54, 63)],
               label="No", label_pos=(54, 65.5))

    # ── RIGHT BRANCH (x = 118): Client Inquiries Review ──────────────
    fc.rect("dir_inq", 118, 78, 38, 7,
            "Review Client Inquiries\nInspect Topic, Org & Dates", wrap_w=32)
    fc.diamond("dir_eval", 118, 63, 34, 10, "Aligns with\nTTBDO Thrust?", wrap_w=16)

    # No -> Reject/Revision (x = 96)
    fc.rect("dir_rej", 96, 46, 26, 7,
            "Mark 'rejected' or 'in_review'\nFlag Revision Needed",
            bg=LIGHT_RED, border=RED, wrap_w=24)

    # Yes -> Endorse (x = 132)
    fc.rect("dir_rev", 132, 46, 26, 7,
            "Mark 'reviewed' (Endorse)\nSave Director Notes",
            bg=LIGHT_GREEN, border=GREEN, wrap_w=24)
    fc.io_box("dir_notif_inq", 132, 32, 26, 7,
              "Send In-System Alert to\nStaff & Admin",
              bg=LIGHT_GREEN, border=GREEN, wrap_w=24)

    fc.connect("area", "right", "dir_inq", "top", via=[(118, 93)],
               label="Client Inquiries", label_pos=(102, 95.5))
    fc.connect("dir_inq", "bottom", "dir_eval", "top")
    fc.connect("dir_eval", "left", "dir_rej", "top", via=[(96, 63)],
               label="No", label_pos=(96, 65.5))
    fc.connect("dir_eval", "right", "dir_rev", "top", via=[(132, 63)],
               label="Yes", label_pos=(132, 65.5))
    fc.connect("dir_rev", "bottom", "dir_notif_inq", "top")

    # ── END & MERGE RAIL (y = 20) ────────────────────────────────────
    fc.oval("end", 76, 12, 32, 6, "END: Director Session Closed",
            bg=LIGHT_SLATE, border=SLATE)

    merge_y = 20
    fc.connect("dir_notif_ev", "bottom", "end", "top", via=[(20, merge_y), (76, merge_y)])
    fc.connect("dir_ok", "bottom", "end", "top", via=[(54, merge_y), (76, merge_y)])
    fc.connect("dir_rej", "bottom", "end", "top", via=[(96, merge_y), (76, merge_y)])
    fc.connect("dir_notif_inq", "bottom", "end", "top", via=[(132, merge_y), (76, merge_y)])

    fc.draw_legend(76, 4)
    return fc.save("flowchart_director")


# ======================================================================
# 3. ADMIN ROLE FLOWCHART
# ======================================================================
def build_admin():
    fc = FlowchartCanvas(
        width=176, height=144, figsize=(15.5, 12.6),
        title="ADMINISTRATOR ROLE WORKFLOW FLOWCHART",
        subtitle="System Governance · Content Corrections · Official Approvals · Sole Deletion Authority"
    )

    # Top Spine (x = 88)
    fc.oval("start", 88, 133, 38, 7.5, "START: Admin Logs In\n(/admin/login · role = 'admin')", wrap_w=32)
    fc.rect("dash", 88, 121, 64, 7,
            "Admin Governance Dashboard\ncanEdit = true | canReview = true | canApprove = true | canDelete = true",
            bold=True, wrap_w=62)
    fc.diamond("gov", 88, 107, 34, 10, "Select Governance\nArea?", wrap_w=18)

    fc.connect("start", "bottom", "dash", "top")
    fc.connect("dash", "bottom", "gov", "top")

    # ── LEFT BRANCH (x = 32): Content Oversight & Deletion ───────────
    fc.rect("adm_rev", 32, 92, 36, 7,
            "Review Published Events,\nDaily Logs & News Articles", wrap_w=30)
    fc.diamond("adm_act", 32, 77, 30, 10, "Action\nNeeded?", wrap_w=14)
    fc.diamond("adm_type", 32, 60, 28, 10, "Correct or\nDelete?", wrap_w=14)

    # Correct (x = 18)
    fc.rect("adm_edit", 18, 43, 22, 7,
            "Edit Content & Clear\nDirector Suggestions", wrap_w=20)
    # Delete (x = 46)
    fc.rect("adm_del", 46, 43, 22, 7,
            "Permanent Delete\n(canDelete = true)",
            bg=LIGHT_RED, border=RED, wrap_w=20)

    fc.connect("gov", "left", "adm_rev", "top", via=[(32, 107)],
               label="Content Oversight", label_pos=(52, 109.5))
    fc.connect("adm_rev", "bottom", "adm_act", "top")
    fc.connect("adm_act", "bottom", "adm_type", "top", label="Yes", label_offset=(3.0, 0))
    fc.connect("adm_type", "left", "adm_edit", "top", via=[(18, 60)],
               label="Correct", label_pos=(18, 62.5))
    fc.connect("adm_type", "right", "adm_del", "top", via=[(46, 60)],
               label="Delete", label_pos=(46, 62.5))

    # ── CENTER BRANCH (x = 88): Inquiry Governance ───────────────────
    fc.rect("adm_inq", 88, 92, 36, 7,
            "Review Pending & Director-\nReviewed Inquiries", wrap_w=30)
    fc.rect("adm_mon", 88, 78, 36, 7,
            "Monitor Staff Turnaround\n& Visit Countdown", wrap_w=28)
    fc.diamond("adm_dec", 88, 62, 28, 10, "Approve\nBooking?", wrap_w=14)

    # Yes -> Approve (x = 74)
    fc.rect("adm_app", 74, 43, 22, 7,
            "Official Approval\n(approved_by = admin_id)",
            bg=LIGHT_GREEN, border=GREEN, bold=True, wrap_w=20)
    fc.io_box("adm_app_em", 74, 29, 20, 6.5,
              "Send Approval Email\nto Client",
              bg=LIGHT_GREEN, border=GREEN, wrap_w=18)

    # No -> In Review / Decline (x = 104)
    fc.rect("adm_hold", 104, 43, 24, 7,
            "Keep 'in_review' or\nMark 'declined'",
            bg=LIGHT_RED, border=RED, wrap_w=22)
    fc.io_box("adm_hold_em", 104, 29, 22, 6.5,
              "Send Decline Email\n(if declined)",
              bg=LIGHT_RED, border=RED, wrap_w=20)

    fc.connect("gov", "bottom", "adm_inq", "top",
               label="Inquiries", label_pos=(93.5, 99))
    fc.connect("adm_inq", "bottom", "adm_mon", "top")
    fc.connect("adm_mon", "bottom", "adm_dec", "top")
    fc.connect("adm_dec", "left", "adm_app", "top", via=[(74, 62)],
               label="Yes", label_pos=(74, 64.5))
    fc.connect("adm_app", "bottom", "adm_app_em", "top")
    fc.connect("adm_dec", "right", "adm_hold", "top", via=[(104, 62)],
               label="No", label_pos=(104, 64.5))
    fc.connect("adm_hold", "bottom", "adm_hold_em", "top")

    # ── RIGHT BRANCH (x = 148): Site Settings & Audit ────────────────
    fc.rect("adm_set", 148, 92, 34, 7,
            "Site Settings & Platform\nConfiguration", wrap_w=28)
    fc.rect("adm_upd", 148, 78, 34, 7,
            "Update Hero Copy, Office\nContacts & Social Links", wrap_w=28)
    fc.rect("adm_aud", 148, 64, 34, 7,
            "Audit In-System Feedback\n& Notification Logs", wrap_w=28)

    fc.connect("gov", "right", "adm_set", "top", via=[(148, 107)],
               label="Site Config", label_pos=(126, 109.5))
    fc.connect("adm_set", "bottom", "adm_upd", "top")
    fc.connect("adm_upd", "bottom", "adm_aud", "top")

    # ── END & MERGE RAIL (y = 20) ────────────────────────────────────
    fc.oval("end", 88, 12, 32, 6, "END: Admin Session Closed",
            bg=LIGHT_SLATE, border=SLATE)

    merge_y = 20
    # Left No -> external left routing lane at x = 3 -> merge
    fc.connect("adm_act", "left", "end", "top",
               via=[(3, 77), (3, merge_y), (88, merge_y)],
               label="No", label_pos=(10, 79.5))
    # Left Correct -> merge
    fc.connect("adm_edit", "bottom", "end", "top", via=[(18, merge_y), (88, merge_y)])
    # Left Delete -> merge
    fc.connect("adm_del", "bottom", "end", "top", via=[(46, merge_y), (88, merge_y)])
    # Center Yes -> merge
    fc.connect("adm_app_em", "bottom", "end", "top", via=[(74, merge_y), (88, merge_y)])
    # Center No -> merge
    fc.connect("adm_hold_em", "bottom", "end", "top", via=[(104, merge_y), (88, merge_y)])
    # Right Settings -> merge
    fc.connect("adm_aud", "bottom", "end", "top", via=[(148, merge_y), (88, merge_y)])

    fc.draw_legend(88, 4)
    return fc.save("flowchart_admin")


# ======================================================================
# 4. EVENT MODULE & PUBLIC CLIENT REGISTRATION FLOWCHART
# ======================================================================
def build_event_module():
    fc = FlowchartCanvas(
        width=168, height=156, figsize=(15.0, 13.8),
        title="EVENT MODULE & CLIENT REGISTRATION FLOWCHART",
        subtitle="Public Activities Calendar · Visit / Meeting Registration · End-to-End Booking Lifecycle"
    )

    # Top Spine (x = 84)
    fc.oval("start", 84, 145, 42, 7.5,
            "START: Visitor Opens Portal\n(GET / · #events Section)", wrap_w=36)
    fc.diamond("act_dec", 84, 131, 36, 10,
               "Browse Calendar or\nBook Visit/Meeting?", wrap_w=20)

    fc.connect("start", "bottom", "act_dec", "top")

    # ── LEFT BRANCH (x = 30): Browse Public Activities Calendar ──────
    fc.rect("cal_filter", 30, 116, 36, 7,
            "Browse Activities Calendar\n(Filter Month, Category, Status)", wrap_w=32)
    fc.diamond("cal_click", 30, 101, 30, 10, "View Event\nDetails?", wrap_w=14)
    fc.rect("ev_page", 30, 85, 34, 7,
            "Open Event Detail Page\n(GET /events/{slug})", wrap_w=28)
    fc.io_box("ev_logs", 30, 70, 32, 7,
              "Display Event Info &\nDaily Activity Logs/Photos",
              bg=LIGHT_GREEN, border=GREEN, wrap_w=28)

    fc.connect("act_dec", "left", "cal_filter", "top", via=[(30, 131)],
               label="Browse Events", label_pos=(50, 133.5))
    fc.connect("cal_filter", "bottom", "cal_click", "top")
    fc.connect("cal_click", "bottom", "ev_page", "top", label="Yes", label_offset=(3.0, 0))
    fc.connect("ev_page", "bottom", "ev_logs", "top")

    # ── RIGHT BRANCH (x = 118): Client Visit / Meeting Registration ──
    fc.rect("book_open", 118, 116, 38, 7,
            "Click 'Inquire / Book Activity'\n(Opens Registration Modal)", wrap_w=34)
    fc.io_box("book_in", 118, 101, 34, 7.5,
              "Input Registration Details\n(Name, Org, Type, Preferred Date)", wrap_w=30)
    fc.diamond("book_val", 118, 85, 30, 10, "Valid Form\nInput?", wrap_w=14)
    fc.rect("err_msg", 78, 85, 22, 7,
            "Show Validation\nErrors in Modal",
            bg=LIGHT_RED, border=RED, wrap_w=18)
    fc.rect("book_save", 118, 70, 38, 7,
            "Store Inquiry (POST /inquiries)\n(status = 'pending')", wrap_w=32)
    fc.diamond("rev_dec", 118, 54, 32, 10,
               "Staff / Admin\nApprove?", wrap_w=16)

    # Approve (x = 96) -> Email + Live Calendar Event
    fc.rect("app_st", 96, 36, 28, 8,
            "Approve & Send Email\n(Schedule Live Event on\nPublic Calendar)",
            bg=LIGHT_GREEN, border=GREEN, bold=True, wrap_w=25)
    # Decline (x = 142) -> Empathetic Email
    fc.rect("dec_st", 142, 36, 26, 8,
            "Decline & Send\nEmpathetic Email\n(status = 'declined')",
            bg=LIGHT_RED, border=RED, wrap_w=22)

    fc.connect("act_dec", "right", "book_open", "top", via=[(118, 131)],
               label="Book Visit / Meeting", label_pos=(109, 133.5))
    fc.connect("book_open", "bottom", "book_in", "top")
    fc.connect("book_in", "bottom", "book_val", "top")
    fc.connect("book_val", "left", "err_msg", "right",
               label="No", label_pos=(96, 87.5))
    fc.connect("err_msg", "top", "book_in", "left", via=[(78, 101)])
    fc.connect("book_val", "bottom", "book_save", "top", label="Yes", label_offset=(3.0, 0))
    fc.connect("book_save", "bottom", "rev_dec", "top")
    fc.connect("rev_dec", "left", "app_st", "top", via=[(96, 54)],
               label="Approve", label_pos=(96, 56.5))
    fc.connect("rev_dec", "right", "dec_st", "top", via=[(142, 54)],
               label="Decline", label_pos=(142, 56.5))

    # ── END & MERGE RAIL (y = 22) ────────────────────────────────────
    fc.oval("end", 84, 13, 32, 6, "END: Process Complete",
            bg=LIGHT_SLATE, border=SLATE)

    merge_y = 22
    fc.connect("ev_logs", "bottom", "end", "top", via=[(30, merge_y), (84, merge_y)])
    fc.connect("cal_click", "right", "end", "top",
               via=[(54, 101), (54, merge_y), (84, merge_y)],
               label="No", label_pos=(50, 103.5))
    fc.connect("app_st", "bottom", "end", "top", via=[(96, merge_y), (84, merge_y)])
    fc.connect("dec_st", "bottom", "end", "top", via=[(142, merge_y), (84, merge_y)])

    fc.draw_legend(84, 4)
    return fc.save("flowchart_event_module")


# ======================================================================
# 4. MERMAID REPRESENTATIONS (.mmd)
# ======================================================================
MERMAID_STAFF = """flowchart TD
    START([START: Staff Logs In<br/>/admin/login, role = 'staff']) --> DASH[Staff Operations Dashboard<br/>canEdit = true, canDelete = false]
    DASH --> MOD{Select Operational Module?}

    MOD -->|Activities & Events| ACT_IN[/Input Event Details<br/>Title, Date, Venue, Category/]
    ACT_IN --> ACT_PUB[Instant Publish to Calendar<br/>approval_status = 'approved']
    ACT_PUB --> ACT_LOGS[Manage Daily Activity Logs<br/>Schedules & Photos]
    ACT_LOGS --> ACT_FB{Director Feedback?}
    ACT_FB -->|Yes| ACT_FIX[Address Feedback & Save<br/>Event remains live]
    ACT_FB -->|No| END([END: Staff Session Closed])
    ACT_FIX --> END

    MOD -->|Inquiries| INQ_VIEW[Review Incoming Inquiries<br/>Track Turnaround in Days]
    INQ_VIEW --> INQ_CD[Monitor Visit Countdown &<br/>Add Internal Admin Notes]
    INQ_CD --> INQ_DEC{Approve or Decline?}
    INQ_DEC -->|Approve| INQ_APP[Set Status = 'approved'<br/>Log approved_by]
    INQ_APP --> INQ_APP_EM[/Send Approval Email to Client/] --> END
    INQ_DEC -->|Decline| INQ_DEC_ST[Set Status = 'declined'<br/>Log responded_at]
    INQ_DEC_ST --> INQ_DEC_EM[/Send Empathetic Decline Email/] --> END

    MOD -->|News & Grants| NEWS_IN[/Input News / Grant Call<br/>Title, Summary, Image/]
    NEWS_IN --> NEWS_META[Set Author = 'TTBDO' & Badge Label]
    NEWS_META --> NEWS_PUB[Publish Article Live] --> END
"""

MERMAID_DIRECTOR = """flowchart TD
    START([START: Director Logs In<br/>/admin/login, role = 'director']) --> DASH[Director Quality Review Dashboard<br/>canReview = true, canEdit = false, canDelete = false]
    DASH --> AREA{Select Review Area?}

    AREA -->|Activities Calendar| DIR_CAL[Browse Live Activities Calendar<br/>Inspect Events & Daily Logs]
    DIR_CAL --> DIR_QUAL{Enhancements Needed?}
    DIR_QUAL -->|Yes| DIR_FB[/Input Feedback Notes<br/>director_comments/]
    DIR_FB --> DIR_NOTIF_EV[/Send In-System Alert to Staff & Admin<br/>Event Stays Live/] --> END([END: Director Session Closed])
    DIR_QUAL -->|No| DIR_OK[No Action Needed<br/>Event Meets Standards] --> END

    AREA -->|Client Inquiries| DIR_INQ[Review Client Inquiries<br/>Inspect Topic, Org & Dates]
    DIR_INQ --> DIR_EVAL{Aligns with TTBDO Thrust?}
    DIR_EVAL -->|Yes| DIR_REV[Mark 'reviewed' & Save Notes]
    DIR_REV --> DIR_NOTIF_INQ[/Send In-System Alert to Staff & Admin/] --> END
    DIR_EVAL -->|No| DIR_REJ[Mark 'rejected' or 'in_review'<br/>Flag Revision Needed] --> END
"""

MERMAID_ADMIN = """flowchart TD
    START([START: Admin Logs In<br/>/admin/login, role = 'admin']) --> DASH[Admin Governance Dashboard<br/>canEdit, canReview, canApprove, canDelete = ALL TRUE]
    DASH --> GOV{Select Governance Area?}

    GOV -->|Content Oversight| ADM_REV[Review Published Events,<br/>Daily Logs & News Articles]
    ADM_REV --> ADM_ACT{Action Needed?}
    ADM_ACT -->|No| END([END: Admin Session Closed])
    ADM_ACT -->|Yes| ADM_TYPE{Correct or Delete?}
    ADM_TYPE -->|Correct| ADM_EDIT[Edit Content & Clear<br/>Director Suggestions] --> END
    ADM_TYPE -->|Delete| ADM_DEL[Permanent Delete<br/>canDelete = true] --> END

    GOV -->|Inquiries| ADM_INQ[Review Pending & Director-<br/>Reviewed Inquiries]
    ADM_INQ --> ADM_MON[Monitor Staff Turnaround<br/>& Visit Countdown]
    ADM_MON --> ADM_DEC{Approve Booking?}
    ADM_DEC -->|Yes| ADM_APP[Official Approval<br/>approved_by = admin_id]
    ADM_APP --> ADM_APP_EM[/Send Approval Email to Client/] --> END
    ADM_DEC -->|No| ADM_HOLD[Keep 'in_review' or Mark 'declined']
    ADM_HOLD --> ADM_HOLD_EM[/Send Decline Email if declined/] --> END

    GOV -->|Site Config| ADM_SET[Site Settings & Platform Config]
    ADM_SET --> ADM_UPD[Update Hero Copy, Contacts & Social Links]
    ADM_UPD --> ADM_AUD[Audit In-System Feedback & Logs] --> END
"""

MERMAID_EVENT_MODULE = """flowchart TD
    START([START: Visitor Opens Portal<br/>GET / · #events Section]) --> ACT_DEC{Browse Calendar or<br/>Book Visit/Meeting?}

    ACT_DEC -->|Browse Events| CAL_FILTER[Browse Activities Calendar<br/>Filter Month, Category, Status]
    CAL_FILTER --> CAL_CLICK{View Event Details?}
    CAL_CLICK -->|No| END([END: Process Complete])
    CAL_CLICK -->|Yes| EV_PAGE[Open Event Detail Page<br/>GET /events/slug]
    EV_PAGE --> EV_LOGS[/Display Event Info &<br/>Daily Activity Logs/Photos/] --> END

    ACT_DEC -->|Book Visit / Meeting| BOOK_OPEN[Click 'Inquire / Book Activity'<br/>Opens Registration Modal]
    BOOK_OPEN --> BOOK_IN[/Input Registration Details<br/>Name, Org, Type, Preferred Date/]
    BOOK_IN --> BOOK_VAL{Valid Form Input?}
    BOOK_VAL -->|No| ERR_MSG[Show Validation Errors in Modal] --> BOOK_IN
    BOOK_VAL -->|Yes| BOOK_SAVE[Store Inquiry POST /inquiries<br/>status = 'pending']
    BOOK_SAVE --> REV_DEC{Staff / Admin Approve?}
    REV_DEC -->|Approve| APP_ST[Approve & Send Email<br/>Schedule Live Event on Public Calendar] --> END
    REV_DEC -->|Decline| DEC_ST[Decline & Send Empathetic Email<br/>status = 'declined'] --> END
"""

for fname, content in [
    ("flowchart_staff.mmd", MERMAID_STAFF),
    ("flowchart_director.mmd", MERMAID_DIRECTOR),
    ("flowchart_admin.mmd", MERMAID_ADMIN),
    ("flowchart_event_module.mmd", MERMAID_EVENT_MODULE),
]:
    with open(os.path.join(IMG_DIR, fname), "w", encoding="utf-8") as f:
        f.write(content.strip() + "\n")

# Generate & Validate all 4 diagrams
staff_png, staff_svg = build_staff()
dir_png, dir_svg = build_director()
adm_png, adm_svg = build_admin()
evt_png, evt_svg = build_event_module()
print("Validated & generated:")
print("  Staff:        ", staff_png, "|", staff_svg)
print("  Director:     ", dir_png, "|", dir_svg)
print("  Admin:        ", adm_png, "|", adm_svg)
print("  Event Module: ", evt_png, "|", evt_svg)


# ======================================================================
# 5. COMPILE WORD DOCUMENT (v3)
# ======================================================================
doc = Document()
for s in doc.sections:
    s.top_margin = Inches(0.85)
    s.bottom_margin = Inches(0.85)
    s.left_margin = Inches(0.85)
    s.right_margin = Inches(0.85)


def set_cell_bg(cell, fill):
    cell._tc.get_or_add_tcPr().append(parse_xml(f'<w:shd {nsdecls("w")} w:fill="{fill}"/>'))


def set_cell_mar(cell, t=100, b=100, l=140, r=140):
    cell._tc.get_or_add_tcPr().append(parse_xml(
        f'<w:tcMar {nsdecls("w")}><w:top w:w="{t}" w:type="dxa"/>'
        f'<w:bottom w:w="{b}" w:type="dxa"/><w:left w:w="{l}" w:type="dxa"/>'
        f'<w:right w:w="{r}" w:type="dxa"/></w:tcMar>'
    ))


def callout(title, text, bg="FDFBF7", bc="7B1113"):
    tbl = doc.add_table(rows=1, cols=1)
    tbl.alignment = WD_TABLE_ALIGNMENT.CENTER
    c = tbl.cell(0, 0)
    c.width = Inches(6.8)
    set_cell_bg(c, bg)
    set_cell_mar(c, 130, 130, 180, 180)
    c._tc.get_or_add_tcPr().append(parse_xml(
        f'<w:tcBorders {nsdecls("w")}><w:left w:val="single" w:sz="24" w:space="0" w:color="{bc}"/>'
        f'<w:top w:val="none"/><w:right w:val="none"/><w:bottom w:val="none"/></w:tcBorders>'
    ))
    p = c.paragraphs[0]
    p.paragraph_format.space_before = Pt(0)
    p.paragraph_format.space_after = Pt(2)
    rt = p.add_run(title + "\n")
    rt.font.name = "Calibri"; rt.font.size = Pt(10.5); rt.font.bold = True
    rt.font.color.rgb = RGBColor(123, 17, 19)
    rb = p.add_run(text)
    rb.font.name = "Calibri"; rb.font.size = Pt(9.5); rb.font.color.rgb = RGBColor(55, 65, 81)
    doc.add_paragraph().paragraph_format.space_after = Pt(6)


def step_list(steps, color):
    for t, d in steps:
        p = doc.add_paragraph()
        p.paragraph_format.space_before = Pt(2)
        p.paragraph_format.space_after = Pt(3)
        r1 = p.add_run("\u2022 " + t + ": ")
        r1.bold = True; r1.font.size = Pt(9.5); r1.font.color.rgb = color
        r2 = p.add_run(d)
        r2.font.size = Pt(9.5); r2.font.color.rgb = RGBColor(55, 65, 81)


# Title Page
tp = doc.add_paragraph(); tp.paragraph_format.space_after = Pt(4)
tr = tp.add_run("UNIVERSITY OF THE PHILIPPINES CEBU\nTECHNOLOGY TRANSFER & BUSINESS DEVELOPMENT OFFICE")
tr.font.name = "Calibri"; tr.font.size = Pt(11); tr.font.bold = True; tr.font.color.rgb = RGBColor(123, 17, 19)

sp = doc.add_paragraph(); sp.paragraph_format.space_after = Pt(8)
sr = sp.add_run("System Role Workflows & Operational Flowcharts Specification")
sr.font.name = "Calibri"; sr.font.size = Pt(20); sr.font.bold = True; sr.font.color.rgb = RGBColor(31, 41, 55)

mp = doc.add_paragraph(); mp.paragraph_format.space_after = Pt(14)
mr = mp.add_run(
    "Document Scope: Role-Based Access Control (RBAC), Governance, Operations & Quality Review\n"
    "Notation Standard: ISO 5807 / ANSI Standard Flowchart Symbols with Strictly Orthogonal Routing\n"
    "Platform: Laravel 11 MVC Platform (UP Cebu TTBDO Portal)"
)
mr.font.name = "Calibri"; mr.font.size = Pt(9.5); mr.font.color.rgb = RGBColor(107, 114, 128)

callout(
    "Executive Summary",
    "This document formalizes the tripartite governance model implemented within the UP Cebu TTBDO web platform. "
    "The system delineates operational execution, executive oversight, and administrative governance among three primary roles: "
    "Staff Member, Director, and Administrator. All flowcharts use standard flowchart notation (Ovals for Start/End, Rectangles for Processes, "
    "Diamonds for Decisions, and Parallelograms for Input/Output) with verified orthogonal routing."
)

# Section 1: Permission Matrix
doc.add_heading("1. Role Authority & Permission Matrix", level=2)
doc.add_paragraph("Permissions enforced via App\\Models\\Admin under the 'admin' authentication guard:").paragraph_format.space_after = Pt(6)

tbl = doc.add_table(rows=7, cols=4); tbl.alignment = WD_TABLE_ALIGNMENT.CENTER
for ci, h in enumerate(["Functional Capability", "Staff Role", "Director Role", "Administrator Role"]):
    c = tbl.cell(0, ci); c.paragraphs[0].text = h
    c.paragraphs[0].runs[0].font.bold = True; c.paragraphs[0].runs[0].font.size = Pt(9.5)
    c.paragraphs[0].runs[0].font.color.rgb = RGBColor(255, 255, 255)
    set_cell_bg(c, "7B1113"); set_cell_mar(c, 110, 110, 120, 120)
for ri, rd in enumerate([
    ["Direct Content Authoring (Events, Daily Logs, News)", "YES (Instant Publish)", "NO (Read & Review Only)", "YES (Full Authority)"],
    ["Public Calendar Immediate Visibility", "YES (approval_status = approved)", "YES (Can view live)", "YES (Can view live)"],
    ["Quality Feedback Comments (director_comments)", "NO (Addresses feedback)", "YES (canReview = true)", "YES (canReview = true)"],
    ["Official Inquiry Approval Authority", "YES (Can coordinate/approve)", "NO (Strategic review only)", "YES (canApprove = true)"],
    ["Inquiry Turnaround Tracking (Days)", "YES", "YES", "YES"],
    ["Content & Record Permanent Deletion", "NO (canDelete = false)", "NO (canDelete = false)", "YES (canDelete = true)"],
], 1):
    bg = "F9FAFB" if ri % 2 == 1 else "FFFFFF"
    for ci, t in enumerate(rd):
        c = tbl.cell(ri, ci); c.paragraphs[0].text = t; c.paragraphs[0].runs[0].font.size = Pt(9)
        if ci == 0: c.paragraphs[0].runs[0].font.bold = True
        set_cell_bg(c, bg); set_cell_mar(c, 90, 90, 120, 120)
doc.add_paragraph().paragraph_format.space_after = Pt(12)

# Section 2: Staff
doc.add_page_break()
doc.add_heading("2. Staff Member Role: Operational Execution & Instant Publishing", level=1)
doc.add_paragraph(
    "The Staff role manages day-to-day scheduling of visits, incubation activities, client inquiries, and news/grant announcements. "
    "Events created by Staff publish immediately (approval_status = 'approved') to the public calendar without waiting for pre-approval."
).paragraph_format.space_after = Pt(6)
doc.add_heading("2.1 Staff Role Flowchart", level=2)
doc.add_picture(staff_png, width=Inches(6.7))
doc.add_paragraph().paragraph_format.space_after = Pt(6)
doc.add_heading("2.2 Step-by-Step Staff Process Walkthrough", level=2)
step_list([
    ("Authentication & Dashboard", "Staff logs in via /admin/login and accesses the Staff Operations Dashboard (canEdit = true, canDelete = false)."),
    ("Activities & Events", "Staff inputs event details and publishes immediately (approval_status = 'approved'). Staff also adds daily activity logs with photos and addresses any Director feedback while keeping the event live."),
    ("Inquiries & Bookings", "Staff tracks inquiry turnaround in days, monitors visit countdowns, adds internal notes, and approves or declines requests (triggering automated client emails)."),
    ("News & Grants", "Staff creates articles with author fixed to 'TTBDO' and selects badge labels before publishing live."),
], RGBColor(123, 17, 19))

# Section 3: Director
doc.add_page_break()
doc.add_heading("3. Director Role: Executive Oversight & Quality Review", level=1)
doc.add_paragraph(
    "The Director acts as a non-destructive observer (canReview = true, canEdit = false, canDelete = false), "
    "reviewing live published events and evaluating client inquiries without blocking daily operations."
).paragraph_format.space_after = Pt(6)
doc.add_heading("3.1 Director Role Flowchart", level=2)
doc.add_picture(dir_png, width=Inches(6.7))
doc.add_paragraph().paragraph_format.space_after = Pt(6)
doc.add_heading("3.2 Step-by-Step Director Process Walkthrough", level=2)
step_list([
    ("Authentication & Dashboard", "Director logs in via /admin/login and accesses the Quality Review Dashboard."),
    ("Live Activities Review", "Director inspects published events and daily logs. If enhancements are needed, Director enters director_comments, sending an in-system alert to Staff and Admin while the event stays live."),
    ("Strategic Inquiry Evaluation", "Director evaluates inquiries against TTBDO commercialization thrust: endorses ('reviewed') with alert notifications, or flags revision ('rejected' / 'in_review')."),
], RGBColor(180, 131, 11))

# Section 4: Admin
doc.add_page_break()
doc.add_heading("4. Administrator Role: System Governance & Maintenance", level=1)
doc.add_paragraph(
    "The Administrator exercises complete governance across all modules (canEdit, canReview, canApprove, canDelete = all true), "
    "holding sole deletion authority and final approval oversight."
).paragraph_format.space_after = Pt(6)
doc.add_heading("4.1 Administrator Role Flowchart", level=2)
doc.add_picture(adm_png, width=Inches(6.7))
doc.add_paragraph().paragraph_format.space_after = Pt(6)
doc.add_heading("4.2 Step-by-Step Administrator Process Walkthrough", level=2)
step_list([
    ("Authentication & Dashboard", "Admin logs in via /admin/login with full system privileges."),
    ("Content Oversight & Deletion", "Admin reviews live publications and either directly edits content (clearing addressed Director comments) or permanently deletes obsolete records (canDelete = true)."),
    ("Inquiry Governance", "Admin reviews pending and Director-reviewed inquiries, monitors staff turnaround, and issues official approval (approved_by = admin_id) or hold/decline status with email notification."),
    ("Site Settings & Audit", "Admin updates hero copy, office contacts, and social links, and audits in-system notification logs."),
], RGBColor(22, 101, 52))

# Section 5: Event Module & Client Registration
doc.add_page_break()
doc.add_heading("5. Event Module & Client Visit/Meeting Registration Flow", level=1)
doc.add_paragraph(
    "This flowchart documents the public-facing Event & Registration module: how external visitors browse the "
    "TTBDO Activities Calendar, open daily activity logs, or submit a visit/meeting registration via the Booking Modal "
    "(POST /inquiries), and how approved bookings transition into live calendar events."
).paragraph_format.space_after = Pt(6)
doc.add_heading("5.1 Event Module & Client Registration Flowchart", level=2)
doc.add_picture(evt_png, width=Inches(6.7))
doc.add_paragraph().paragraph_format.space_after = Pt(6)
doc.add_heading("5.2 Step-by-Step Event & Registration Walkthrough", level=2)
step_list([
    ("Public Calendar Browsing", "Visitors open the portal (GET /), filter the TTBDO Activities Calendar by Month, Year, Category, or Status, and open approved event pages (GET /events/{slug}) to view daily activity logs and photos."),
    ("Client Visit / Meeting Registration", "Visitors click 'Inquire / Book Activity' to open the Booking Modal and enter their Name, Email, Organization, Category (Activity, Meeting, University Visit, Incubation, etc.), Subject, Preferred Date, and Message."),
    ("Validation & Submission", "POST /inquiries validates required fields; invalid inputs display errors in the modal, while valid submissions are saved to the inquiries table with status = 'pending'."),
    ("Approval & Calendar Integration", "Staff or Admin reviews the pending request. Approved bookings trigger InquiryApprovedMail to the client and can be scheduled as live Events (approval_status = 'approved') on the public calendar; declined requests trigger InquiryDeclinedMail."),
], RGBColor(123, 17, 19))

# Section 6: Validation Summary
doc.add_page_break()
doc.add_heading("6. Structural & Logic Validation Summary", level=1)
callout(
    "Automated Geometric & Logical Verification",
    "All four flowcharts passed automated Python geometric validation prior to export:\n"
    "1. Zero node-to-node overlaps across all columns and branches.\n"
    "2. Zero connector segments intersecting or passing through any non-endpoint shape.\n"
    "3. 100% 90-degree orthogonal routing with explicit external bypass lanes.\n"
    "4. Standard ISO/ANSI flowchart notation (Oval, Rectangle, Diamond, Parallelogram).\n"
    "5. Note on Inquiry Approval: Per tests/Feature/RoleWorkflowTest.php and InquiryController.php, both Staff and Admin can execute approve/decline actions on inquiries, while Admin::canApprove() gates event approval endpoints and formal governance."
)

DOCX_PATH = os.path.join(OUT_DIR, "UP_Cebu_TTBDO_Role_Flowcharts_v4.docx")
doc.save(DOCX_PATH)
print("DOCX saved to:", DOCX_PATH)
