"""
DeSpace 3D Studio v4.0 — High-Detail Multi-Material Furniture Mesh Primitives.

Provides watertight, studio-grade procedural 3D primitives with:
- Chamfered/beveled panels catching realistic PBR rim highlights
- World-proportional tileable UV coordinates aligned to grain direction
- Arbitrary-axis cylinders & splayed tapered legs resting cleanly on Y=0
- Continuous slanted diagonal beams (A-frame ladders, Farmhouse X-braces)
- Authentic 3D furniture hardware (bow pulls, U-bars, cup pulls, lathe knobs,
  wood block handles, keyhole locks, concealed European cup hinges, barn track
  & roller assemblies)
- Open cutout doors (true see-through horizontal louver slats & vertical vent
  cutout slots, framed glass doors, mirrored doors, tufted quilted panels)
"""

import math
from typing import Dict, Any, Tuple, List, Optional

Vec3 = Tuple[float, float, float]


def _vec_sub(a: Vec3, b: Vec3) -> Vec3:
    return (a[0] - b[0], a[1] - b[1], a[2] - b[2])


def _vec_add(a: Vec3, b: Vec3) -> Vec3:
    return (a[0] + b[0], a[1] + b[1], a[2] + b[2])


def _vec_scale(a: Vec3, s: float) -> Vec3:
    return (a[0] * s, a[1] * s, a[2] * s)


def _vec_cross(a: Vec3, b: Vec3) -> Vec3:
    return (
        a[1] * b[2] - a[2] * b[1],
        a[2] * b[0] - a[0] * b[2],
        a[0] * b[1] - a[1] * b[0],
    )


def _vec_norm(a: Vec3) -> Vec3:
    ln = math.sqrt(a[0] * a[0] + a[1] * a[1] + a[2] * a[2])
    if ln < 1e-9:
        return (0.0, 1.0, 0.0)
    return (a[0] / ln, a[1] / ln, a[2] / ln)


def get_submesh(part: Dict[str, Any], mat_key: str) -> Dict[str, List]:
    """Return or create the geometry buffer bucket for `mat_key` inside an articulated part."""
    submeshes = part.setdefault("submeshes", {})
    buf = submeshes.get(mat_key)
    if buf is None:
        buf = {"positions": [], "normals": [], "uvs": [], "indices": []}
        submeshes[mat_key] = buf
    return buf


def _append_quad(
    buf: Dict[str, List],
    v0: Vec3,
    v1: Vec3,
    v2: Vec3,
    v3: Vec3,
    norm: Vec3,
    uv0: Tuple[float, float],
    uv1: Tuple[float, float],
    uv2: Tuple[float, float],
    uv3: Tuple[float, float],
):
    pos = buf["positions"]
    nrm = buf["normals"]
    uvs = buf["uvs"]
    idx = buf["indices"]
    base = len(pos) // 3
    for v, uv in ((v0, uv0), (v1, uv1), (v2, uv2), (v3, uv3)):
        pos.extend(v)
        nrm.extend(norm)
        uvs.extend(uv)
    idx.extend((base, base + 1, base + 2, base, base + 2, base + 3))


def _append_tri(
    buf: Dict[str, List],
    v0: Vec3,
    v1: Vec3,
    v2: Vec3,
    norm: Vec3,
    uv0: Tuple[float, float],
    uv1: Tuple[float, float],
    uv2: Tuple[float, float],
):
    pos = buf["positions"]
    nrm = buf["normals"]
    uvs = buf["uvs"]
    idx = buf["indices"]
    base = len(pos) // 3
    for v, uv in ((v0, uv0), (v1, uv1), (v2, uv2)):
        pos.extend(v)
        nrm.extend(norm)
        uvs.extend(uv)
    idx.extend((base, base + 1, base + 2))


def _face_uv_rect(span_u: float, span_v: float, uv_scale: float, uv_offset: Tuple[float, float] = (0.0, 0.0)):
    ou, ov = uv_offset
    su = max(0.02, span_u * uv_scale)
    sv = max(0.02, span_v * uv_scale)
    return (ou, ov + sv), (ou + su, ov + sv), (ou + su, ov), (ou, ov)


# -----------------------------------------------------------------------------
# 1. Core Boxes & Beveled Architectural Panels
# -----------------------------------------------------------------------------
def add_box(
    part: Dict[str, Any],
    center: Vec3,
    size: Vec3,
    mat: str = "wood_body",
    uv_scale: float = 1.45,
    uv_offset: Tuple[float, float] = (0.0, 0.0),
):
    """Append a crisp watertight box with world-proportional tileable UVs."""
    buf = get_submesh(part, mat)
    cx, cy, cz = center
    w, h, d = size
    sx, sy, sz = w * 0.5, h * 0.5, d * 0.5

    faces = [
        # Front (+Z)
        ((cx - sx, cy - sy, cz + sz), (cx + sx, cy - sy, cz + sz), (cx + sx, cy + sy, cz + sz), (cx - sx, cy + sy, cz + sz), (0.0, 0.0, 1.0), w, h),
        # Back (-Z)
        ((cx + sx, cy - sy, cz - sz), (cx - sx, cy - sy, cz - sz), (cx - sx, cy + sy, cz - sz), (cx + sx, cy + sy, cz - sz), (0.0, 0.0, -1.0), w, h),
        # Top (+Y)
        ((cx - sx, cy + sy, cz + sz), (cx + sx, cy + sy, cz + sz), (cx + sx, cy + sy, cz - sz), (cx - sx, cy + sy, cz - sz), (0.0, 1.0, 0.0), w, d),
        # Bottom (-Y)
        ((cx - sx, cy - sy, cz - sz), (cx + sx, cy - sy, cz - sz), (cx + sx, cy - sy, cz + sz), (cx - sx, cy - sy, cz + sz), (0.0, -1.0, 0.0), w, d),
        # Right (+X)
        ((cx + sx, cy - sy, cz + sz), (cx + sx, cy - sy, cz - sz), (cx + sx, cy + sy, cz - sz), (cx + sx, cy + sy, cz + sz), (1.0, 0.0, 0.0), d, h),
        # Left (-X)
        ((cx - sx, cy - sy, cz - sz), (cx - sx, cy - sy, cz + sz), (cx - sx, cy + sy, cz + sz), (cx - sx, cy + sy, cz - sz), (-1.0, 0.0, 0.0), d, h),
    ]
    for v0, v1, v2, v3, n, su, sv in faces:
        uv0, uv1, uv2, uv3 = _face_uv_rect(su, sv, uv_scale, uv_offset)
        _append_quad(buf, v0, v1, v2, v3, n, uv0, uv1, uv2, uv3)


def add_beveled_box(
    part: Dict[str, Any],
    center: Vec3,
    size: Vec3,
    bevel: float = 0.0028,
    mat: str = "wood_front",
    uv_scale: float = 1.45,
    uv_offset: Tuple[float, float] = (0.0, 0.0),
):
    """
    Append a watertight chamfered/beveled panel (6 inset planar faces + 12 beveled
    45-degree edge strips + 8 corner facets). Catches crisp studio rim highlights.
    """
    w, h, d = size
    b = min(bevel, w * 0.22, h * 0.22, d * 0.22)
    if b < 0.0005:
        add_box(part, center, size, mat=mat, uv_scale=uv_scale, uv_offset=uv_offset)
        return

    buf = get_submesh(part, mat)
    cx, cy, cz = center
    hx, hy, hz = w * 0.5, h * 0.5, d * 0.5
    ix, iy, iz = hx - b, hy - b, hz - b

    # 6 primary inset faces (CCW outward)
    # Front (+Z)
    f_bl = (cx - ix, cy - iy, cz + hz)
    f_br = (cx + ix, cy - iy, cz + hz)
    f_tr = (cx + ix, cy + iy, cz + hz)
    f_tl = (cx - ix, cy + iy, cz + hz)
    # Back (-Z)
    k_bl = (cx + ix, cy - iy, cz - hz)
    k_br = (cx - ix, cy - iy, cz - hz)
    k_tr = (cx - ix, cy + iy, cz - hz)
    k_tl = (cx + ix, cy + iy, cz - hz)
    # Top (+Y)
    t_fl = (cx - ix, cy + hy, cz + iz)
    t_fr = (cx + ix, cy + hy, cz + iz)
    t_br = (cx + ix, cy + hy, cz - iz)
    t_bl = (cx - ix, cy + hy, cz - iz)
    # Bottom (-Y)
    b_bl = (cx - ix, cy - hy, cz - iz)
    b_br = (cx + ix, cy - hy, cz - iz)
    b_fr = (cx + ix, cy - hy, cz + iz)
    b_fl = (cx - ix, cy - hy, cz + iz)
    # Right (+X)
    r_fb = (cx + hx, cy - iy, cz + iz)
    r_bb = (cx + hx, cy - iy, cz - iz)
    r_bt = (cx + hx, cy + iy, cz - iz)
    r_ft = (cx + hx, cy + iy, cz + iz)
    # Left (-X)
    l_bb = (cx - hx, cy - iy, cz - iz)
    l_fb = (cx - hx, cy - iy, cz + iz)
    l_ft = (cx - hx, cy + iy, cz + iz)
    l_bt = (cx - hx, cy + iy, cz - iz)

    for v0, v1, v2, v3, n, su, sv in (
        (f_bl, f_br, f_tr, f_tl, (0.0, 0.0, 1.0), w - 2 * b, h - 2 * b),
        (k_bl, k_br, k_tr, k_tl, (0.0, 0.0, -1.0), w - 2 * b, h - 2 * b),
        (t_fl, t_fr, t_br, t_bl, (0.0, 1.0, 0.0), w - 2 * b, d - 2 * b),
        (b_bl, b_br, b_fr, b_fl, (0.0, -1.0, 0.0), w - 2 * b, d - 2 * b),
        (r_fb, r_bb, r_bt, r_ft, (1.0, 0.0, 0.0), d - 2 * b, h - 2 * b),
        (l_bb, l_fb, l_ft, l_bt, (-1.0, 0.0, 0.0), d - 2 * b, h - 2 * b),
    ):
        uv0, uv1, uv2, uv3 = _face_uv_rect(su, sv, uv_scale, uv_offset)
        _append_quad(buf, v0, v1, v2, v3, n, uv0, uv1, uv2, uv3)

    s2 = 0.70710678
    s3 = 0.57735027
    bev_uv = ((0.0, 0.02), (0.08, 0.02), (0.08, 0.0), (0.0, 0.0))

    # 12 chamfer edge strips (all CCW outward)
    chamfers = [
        # Front-Top, Front-Bottom, Front-Right, Front-Left
        (f_tl, f_tr, t_fr, t_fl, (0.0, s2, s2)),
        (b_fl, b_fr, f_br, f_bl, (0.0, -s2, s2)),
        (f_br, r_fb, r_ft, f_tr, (s2, 0.0, s2)),
        (l_fb, f_bl, f_tl, l_ft, (-s2, 0.0, s2)),
        # Back-Top, Back-Bottom, Back-Right, Back-Left
        (k_tl, k_tr, t_bl, t_br, (0.0, s2, -s2)),
        (b_br, b_bl, k_br, k_bl, (0.0, -s2, -s2)),
        (r_bb, k_bl, k_tl, r_bt, (s2, 0.0, -s2)),
        (k_br, l_bb, l_bt, k_tr, (-s2, 0.0, -s2)),
        # Top-Right, Top-Left, Bottom-Right, Bottom-Left
        (t_fr, r_ft, r_bt, t_br, (s2, s2, 0.0)),
        (l_ft, t_fl, t_bl, l_bt, (-s2, s2, 0.0)),
        (r_fb, b_fr, b_br, r_bb, (s2, -s2, 0.0)),
        (b_fl, l_fb, l_bb, b_bl, (-s2, -s2, 0.0)),
    ]
    for v0, v1, v2, v3, n in chamfers:
        _append_quad(buf, v0, v1, v2, v3, n, *bev_uv)

    # 8 corner triangles (CCW outward)
    c_uv = ((0.0, 0.01), (0.01, 0.01), (0.005, 0.0))
    corners = [
        (f_tr, r_ft, t_fr, (s3, s3, s3)),
        (f_tl, t_fl, l_ft, (-s3, s3, s3)),
        (f_br, b_fr, r_fb, (s3, -s3, s3)),
        (f_bl, l_fb, b_fl, (-s3, -s3, s3)),
        (k_tl, t_br, r_bt, (s3, s3, -s3)),
        (k_tr, l_bt, t_bl, (-s3, s3, -s3)),
        (k_bl, r_bb, b_br, (s3, -s3, -s3)),
        (k_br, b_bl, l_bb, (-s3, -s3, -s3)),
    ]
    for v0, v1, v2, n in corners:
        _append_tri(buf, v0, v1, v2, n, *c_uv)


# -----------------------------------------------------------------------------
# 2. Cylinders, Tapered Splayed Legs, Continuous Slanted Beams
# -----------------------------------------------------------------------------
def add_cylinder(
    part: Dict[str, Any],
    p0: Vec3,
    p1: Vec3,
    r0: float,
    r1: Optional[float] = None,
    segments: int = 14,
    mat: str = "metal_chrome",
    cap_start: bool = True,
    cap_end: bool = True,
):
    """Append an arbitrary-axis cylinder/frustum between p0 and p1 with smooth normals."""
    if r1 is None:
        r1 = r0
    axis_raw = _vec_sub(p1, p0)
    length = math.sqrt(axis_raw[0] ** 2 + axis_raw[1] ** 2 + axis_raw[2] ** 2)
    if length < 1e-6:
        return
    axis = _vec_scale(axis_raw, 1.0 / length)
    up_ref = (0.0, 1.0, 0.0) if abs(axis[1]) < 0.92 else (1.0, 0.0, 0.0)
    u_vec = _vec_norm(_vec_cross(up_ref, axis))
    v_vec = _vec_cross(axis, u_vec)

    buf = get_submesh(part, mat)
    ring0: List[Vec3] = []
    ring1: List[Vec3] = []
    radial: List[Vec3] = []

    slope = (r0 - r1) / max(length, 1e-6)
    for s in range(segments):
        ang = (2.0 * math.pi * s) / segments
        ca, sa = math.cos(ang), math.sin(ang)
        rad = _vec_add(_vec_scale(u_vec, ca), _vec_scale(v_vec, sa))
        radial.append(_vec_norm(_vec_add(rad, _vec_scale(axis, slope))))
        ring0.append(_vec_add(p0, _vec_scale(rad, r0)))
        ring1.append(_vec_add(p1, _vec_scale(rad, r1)))

    pos = buf["positions"]
    nrm = buf["normals"]
    uvs = buf["uvs"]
    idx = buf["indices"]

    # Smooth side quads
    for s in range(segments):
        sn = (s + 1) % segments
        base = len(pos) // 3
        u0 = s / segments
        u1 = (s + 1) / segments
        verts = (ring0[s], ring0[sn], ring1[sn], ring1[s])
        norms = (radial[s], radial[sn], radial[sn], radial[s])
        tcoords = ((u0, 1.0), (u1, 1.0), (u1, 0.0), (u0, 0.0))
        for v, n, tc in zip(verts, norms, tcoords):
            pos.extend(v)
            nrm.extend(n)
            uvs.extend(tc)
        idx.extend((base, base + 1, base + 2, base, base + 2, base + 3))

    if cap_start and r0 > 1e-5:
        n_start = _vec_scale(axis, -1.0)
        for s in range(segments):
            sn = (s + 1) % segments
            _append_tri(buf, p0, ring0[sn], ring0[s], n_start, (0.5, 0.5), (0.5, 0.0), (0.0, 0.5))

    if cap_end and r1 > 1e-5:
        n_end = axis
        for s in range(segments):
            sn = (s + 1) % segments
            _append_tri(buf, p1, ring1[s], ring1[sn], n_end, (0.5, 0.5), (0.5, 0.0), (0.0, 0.5))


def add_tapered_prism_leg(
    part: Dict[str, Any],
    bot_center: Vec3,
    top_center: Vec3,
    bot_size: Tuple[float, float],
    top_size: Tuple[float, float],
    mat: str = "leg_material",
    uv_scale: float = 1.5,
):
    """
    Append a splayed rectangular/square tapered leg resting flush on Y=bot_center[1]
    and attaching cleanly to the cabinet underside at Y=top_center[1].
    """
    buf = get_submesh(part, mat)
    bx, by, bz = bot_center
    tx, ty, tz = top_center
    bw, bd = bot_size[0] * 0.5, bot_size[1] * 0.5
    tw, td = top_size[0] * 0.5, top_size[1] * 0.5

    # Bottom 4 corners (FL, FR, BR, BL)
    b_fl = (bx - bw, by, bz + bd)
    b_fr = (bx + bw, by, bz + bd)
    b_br = (bx + bw, by, bz - bd)
    b_bl = (bx - bw, by, bz - bd)
    # Top 4 corners
    t_fl = (tx - tw, ty, tz + td)
    t_fr = (tx + tw, ty, tz + td)
    t_br = (tx + tw, ty, tz - td)
    t_bl = (tx - tw, ty, tz - td)

    leg_h = max(0.02, ty - by)
    avg_w = (bot_size[0] + top_size[0]) * 0.5

    def quad_auto_norm(v0: Vec3, v1: Vec3, v2: Vec3, v3: Vec3, su: float, sv: float):
        n = _vec_norm(_vec_cross(_vec_sub(v1, v0), _vec_sub(v2, v0)))
        uv0, uv1, uv2, uv3 = _face_uv_rect(su, sv, uv_scale)
        _append_quad(buf, v0, v1, v2, v3, n, uv0, uv1, uv2, uv3)

    quad_auto_norm(b_fl, b_fr, t_fr, t_fl, avg_w, leg_h)  # Front
    quad_auto_norm(b_br, b_bl, t_bl, t_br, avg_w, leg_h)  # Back
    quad_auto_norm(b_fr, b_br, t_br, t_fr, avg_w, leg_h)  # Right
    quad_auto_norm(b_bl, b_fl, t_fl, t_bl, avg_w, leg_h)  # Left
    _append_quad(buf, t_fl, t_fr, t_br, t_bl, (0.0, 1.0, 0.0), (0, 1), (1, 1), (1, 0), (0, 0))
    _append_quad(buf, b_bl, b_br, b_fr, b_fl, (0.0, -1.0, 0.0), (0, 1), (1, 1), (1, 0), (0, 0))


def add_slanted_beam(
    part: Dict[str, Any],
    p0_xy: Tuple[float, float],
    p1_xy: Tuple[float, float],
    thickness: float,
    z_center: float,
    depth_z: float,
    mat: str = "wood_body",
    uv_scale: float = 1.4,
):
    """
    Build a continuous smooth diagonal rectangular beam connecting 2D points p0_xy -> p1_xy
    in the XY plane, extruded along Z. Zero stair-stepping!
    Ideal for Grace A-Frame Ladder hypotenuse & Willowbrook Farmhouse diagonal X-braces.
    """
    x0, y0 = p0_xy
    x1, y1 = p1_xy
    dx, dy = x1 - x0, y1 - y0
    length = math.hypot(dx, dy)
    if length < 1e-5:
        return
    ux, uy = dx / length, dy / length
    # Perpendicular in XY plane
    px, py = -uy * (thickness * 0.5), ux * (thickness * 0.5)
    hz = depth_z * 0.5
    zf = z_center + hz
    zb = z_center - hz

    # 4 corner lines along beam: A(p0-p), B(p1-p), C(p1+p), D(p0+p)
    af = (x0 - px, y0 - py, zf)
    bf = (x1 - px, y1 - py, zf)
    cf = (x1 + px, y1 + py, zf)
    df = (x0 + px, y0 + py, zf)

    ab = (x0 - px, y0 - py, zb)
    bb = (x1 - px, y1 - py, zb)
    cb = (x1 + px, y1 + py, zb)
    db = (x0 + px, y0 + py, zb)

    buf = get_submesh(part, mat)
    uv_side = _face_uv_rect(length, thickness, uv_scale)
    uv_edge = _face_uv_rect(length, depth_z, uv_scale)
    uv_cap = _face_uv_rect(depth_z, thickness, uv_scale)

    # Front (+Z) & Back (-Z)
    _append_quad(buf, af, bf, cf, df, (0.0, 0.0, 1.0), *uv_side)
    _append_quad(buf, bb, ab, db, cb, (0.0, 0.0, -1.0), *uv_side)
    # Upper-perp side (+p) & Lower-perp side (-p)
    np_pos = (-uy, ux, 0.0)
    np_neg = (uy, -ux, 0.0)
    _append_quad(buf, df, cf, cb, db, np_pos, *uv_edge)
    _append_quad(buf, ab, bb, bf, af, np_neg, *uv_edge)
    # Start & End caps
    _append_quad(buf, ab, af, df, db, (-ux, -uy, 0.0), *uv_cap)
    _append_quad(buf, bf, bb, cb, cf, (ux, uy, 0.0), *uv_cap)


# -----------------------------------------------------------------------------
# 3. Authentic 3D Furniture Hardware (Handles, Knobs, Locks, Hinges, Barn Track)
# -----------------------------------------------------------------------------
def add_bar_handle(
    part: Dict[str, Any],
    center: Vec3,
    length: float = 0.13,
    orientation: str = "v",  # "v" vertical or "h" horizontal
    mat: str = "metal_black",
    standoff: float = 0.020,
    thickness: float = 0.008,
):
    """Build a crisp modern U-bar / C-bar metallic handle with twin standoffs."""
    cx, cy, cz = center
    half = length * 0.5
    post_off = half * 0.80
    if orientation == "v":
        # Two horizontal standoffs + vertical front bar
        add_box(part, (cx, cy - post_off, cz + standoff * 0.5), (thickness, thickness, standoff), mat=mat)
        add_box(part, (cx, cy + post_off, cz + standoff * 0.5), (thickness, thickness, standoff), mat=mat)
        add_beveled_box(part, (cx, cy, cz + standoff), (thickness * 1.15, length, thickness * 0.9), bevel=0.0015, mat=mat)
    else:
        add_box(part, (cx - post_off, cy, cz + standoff * 0.5), (thickness, thickness, standoff), mat=mat)
        add_box(part, (cx + post_off, cy, cz + standoff * 0.5), (thickness, thickness, standoff), mat=mat)
        add_beveled_box(part, (cx, cy, cz + standoff), (length, thickness * 1.15, thickness * 0.9), bevel=0.0015, mat=mat)


def add_curved_bow_handle(
    part: Dict[str, Any],
    center: Vec3,
    length: float = 0.13,
    orientation: str = "h",
    mat: str = "metal_chrome",
    arch_depth: float = 0.024,
    radius: float = 0.0048,
):
    """Build a gracefully arched brushed-chrome bow handle (Fusion, Spice, Regal Dresser)."""
    cx, cy, cz = center
    segs = 8
    pts: List[Vec3] = []
    for i in range(segs + 1):
        t = i / segs  # 0..1
        u = (t - 0.5) * length
        z = cz + math.sin(t * math.pi) * arch_depth + 0.004
        if orientation == "h":
            pts.append((cx + u, cy, z))
        else:
            pts.append((cx, cy + u, z))
    # Mounting feet
    if orientation == "h":
        add_cylinder(part, (cx - length * 0.5, cy, cz), pts[0], radius * 1.25, radius, segments=8, mat=mat)
        add_cylinder(part, (cx + length * 0.5, cy, cz), pts[-1], radius * 1.25, radius, segments=8, mat=mat)
    else:
        add_cylinder(part, (cx, cy - length * 0.5, cz), pts[0], radius * 1.25, radius, segments=8, mat=mat)
        add_cylinder(part, (cx, cy + length * 0.5, cz), pts[-1], radius * 1.25, radius, segments=8, mat=mat)

    for i in range(segs):
        # Slight center thickening along the grip apex
        r_a = radius * (1.0 + 0.25 * math.sin((i / segs) * math.pi))
        r_b = radius * (1.0 + 0.25 * math.sin(((i + 1) / segs) * math.pi))
        add_cylinder(part, pts[i], pts[i + 1], r_a, r_b, segments=8, mat=mat, cap_start=False, cap_end=False)


def add_cup_pull(
    part: Dict[str, Any],
    center: Vec3,
    width: float = 0.078,
    height: float = 0.028,
    depth: float = 0.016,
    mat: str = "metal_black",
):
    """Build a rustic half-moon farmhouse bin/cup drawer pull (Avenbury)."""
    cx, cy, cz = center
    # Curved mounting flange
    add_beveled_box(part, (cx, cy + height * 0.12, cz + 0.002), (width, height * 0.45, 0.004), bevel=0.001, mat=mat)
    # 6-segment half-arch hood overhanging downward
    segs = 6
    hood_pts: List[Vec3] = []
    for i in range(segs + 1):
        ang = math.pi * (i / segs)  # 0..pi
        x = cx + math.cos(ang) * (width * 0.40)
        y = cy + height * 0.10 - math.sin(ang) * (height * 0.55)
        z = cz + 0.004 + math.sin(ang) * depth
        hood_pts.append((x, y, z))
    for i in range(segs):
        add_cylinder(part, hood_pts[i], hood_pts[i + 1], 0.0055, 0.0055, segments=8, mat=mat)
    # Top cap bridging the arch
    add_beveled_box(part, (cx, cy + height * 0.02, cz + depth * 0.52), (width * 0.72, 0.009, depth * 0.85), bevel=0.002, mat=mat)
    # Two small mounting rivets
    add_cylinder(part, (cx - width * 0.42, cy + height * 0.12, cz + 0.003), (cx - width * 0.42, cy + height * 0.12, cz + 0.006), 0.0035, 0.0028, segments=8, mat=mat)
    add_cylinder(part, (cx + width * 0.42, cy + height * 0.12, cz + 0.003), (cx + width * 0.42, cy + height * 0.12, cz + 0.006), 0.0035, 0.0028, segments=8, mat=mat)


def add_round_knob(
    part: Dict[str, Any],
    center: Vec3,
    radius: float = 0.013,
    depth: float = 0.019,
    mat: str = "metal_black",
    collar_mat: Optional[str] = None,
):
    """Build a multi-stage lathe-profiled circular knob (Aura, Shelvo, Iris)."""
    cx, cy, cz = center
    c_mat = collar_mat or mat
    # Base washer
    add_cylinder(part, (cx, cy, cz), (cx, cy, cz + 0.003), radius * 0.62, radius * 0.52, segments=12, mat=c_mat)
    # Narrow stem
    add_cylinder(part, (cx, cy, cz + 0.003), (cx, cy, cz + depth * 0.58), radius * 0.44, radius * 0.46, segments=12, mat=mat)
    # Flared knob cap + beveled front
    add_cylinder(part, (cx, cy, cz + depth * 0.58), (cx, cy, cz + depth * 0.88), radius * 0.48, radius, segments=14, mat=mat)
    add_cylinder(part, (cx, cy, cz + depth * 0.88), (cx, cy, cz + depth), radius, radius * 0.84, segments=14, mat=mat)


def add_keyhole_lock(
    part: Dict[str, Any],
    center: Vec3,
    radius: float = 0.010,
    mat: str = "metal_chrome",
):
    """Build a brushed-silver circular cylinder lock escutcheon with dark keyhole slot."""
    cx, cy, cz = center
    add_cylinder(part, (cx, cy, cz), (cx, cy, cz + 0.004), radius, radius * 0.92, segments=12, mat=mat)
    add_box(part, (cx, cy, cz + 0.0042), (radius * 0.28, radius * 0.92, 0.0012), mat="shadow_dark")


def add_wood_block_handle(
    part: Dict[str, Any],
    center: Vec3,
    width: float = 0.022,
    height: float = 0.18,
    depth: float = 0.015,
    mat: str = "wood_accent",
):
    """Build a chamfered vertical rectangular light-wood block handle (Wardura, Nexa, Vault)."""
    cx, cy, cz = center
    add_beveled_box(part, (cx, cy, cz + depth * 0.5), (width, height, depth), bevel=0.0025, mat=mat)


def add_cup_hinge(
    part: Dict[str, Any],
    hinge_local_x: float,
    local_y: float,
    back_z: float,
    is_left: bool,
    mat: str = "metal_chrome",
):
    """Add a realistic concealed European soft-close cup hinge on the back inner edge of a door."""
    sign = 1.0 if is_left else -1.0
    # Circular recessed cup + articulated steel arm
    add_cylinder(
        part,
        (hinge_local_x + sign * 0.022, local_y, back_z),
        (hinge_local_x + sign * 0.022, local_y, back_z - 0.005),
        0.013,
        0.013,
        segments=10,
        mat=mat,
    )
    add_box(part, (hinge_local_x + sign * 0.012, local_y, back_z - 0.008), (0.024, 0.014, 0.008), mat=mat)


def add_barn_track_rail(
    carcass: Dict[str, Any],
    width: float,
    rail_y: float,
    front_z: float,
    mat: str = "metal_black",
):
    """Build the full-width horizontal matte-black iron barn door rail + wall spacers + end stops."""
    rail_w = width * 0.95
    rail_z = front_z + 0.014
    add_beveled_box(carcass, (0.0, rail_y, rail_z), (rail_w, 0.018, 0.007), bevel=0.001, mat=mat)
    # 4 circular standoff bolts fixing rail to cabinet apron
    for frac in (-0.42, -0.15, 0.15, 0.42):
        bx = rail_w * frac
        add_cylinder(carcass, (bx, rail_y, front_z), (bx, rail_y, rail_z + 0.005), 0.0065, 0.0065, segments=10, mat=mat)
    # Left & Right bumper end stops
    for sx in (-rail_w * 0.48, rail_w * 0.48):
        add_box(carcass, (sx, rail_y + 0.003, rail_z + 0.003), (0.014, 0.026, 0.014), mat=mat)


def add_barn_door_hangers(
    door_part: Dict[str, Any],
    door_w: float,
    door_h: float,
    door_t: float,
    rail_local_y: float,
    mat: str = "metal_black",
):
    """Attach twin matte-black iron J-straps + rolling wheels onto the top of a sliding barn door."""
    strap_z = door_t * 0.5 + 0.004
    for sx in (-door_w * 0.32, door_w * 0.32):
        # Vertical iron strap descending onto door face with 2 bolt heads
        strap_top = rail_local_y + 0.018
        strap_bot = door_h * 0.5 - 0.11
        strap_h = max(0.08, strap_top - strap_bot)
        add_beveled_box(door_part, (sx, (strap_top + strap_bot) * 0.5, strap_z), (0.022, strap_h, 0.005), bevel=0.001, mat=mat)
        for by in (door_h * 0.5 - 0.032, door_h * 0.5 - 0.082):
            add_cylinder(door_part, (sx, by, strap_z), (sx, by, strap_z + 0.005), 0.0055, 0.0050, segments=8, mat=mat)
        # Circular grooved steel roller wheel riding on rail
        add_cylinder(door_part, (sx, rail_local_y + 0.012, strap_z - 0.008), (sx, rail_local_y + 0.012, strap_z + 0.004), 0.020, 0.020, segments=14, mat=mat)
        # Center wheel axle hub
        add_cylinder(door_part, (sx, rail_local_y + 0.012, strap_z + 0.003), (sx, rail_local_y + 0.012, strap_z + 0.008), 0.007, 0.006, segments=10, mat="metal_chrome")


# -----------------------------------------------------------------------------
# 4. Specialty Facade Door Panel Builders (True Cutouts, Glass, Mirror, Quilted)
# -----------------------------------------------------------------------------
def add_open_louver_door(
    part: Dict[str, Any],
    local_cx: float,
    door_w: float,
    door_h: float,
    door_t: float,
    n_slats: int = 9,
    frame_mat: str = "wood_front",
    slat_mat: str = "wood_accent_h",
    slat_fill_ratio: float = 0.64,
):
    """
    Build a TRUE open horizontal-slat louver door with outer stiles/rails and
    physically separated slats so interior shelves & light are visible through the gaps!
    Used by Metro (001/002) and Ever Fresh Two-Tone (011/012).
    """
    stile_w = max(0.028, min(0.048, door_w * 0.145))
    rail_h = max(0.032, min(0.056, door_h * 0.075))
    inner_w = max(0.04, door_w - stile_w * 2.0)
    inner_h = max(0.08, door_h - rail_h * 2.0)

    # Outer perimeter frame (Left stile, Right stile, Top rail, Bottom rail)
    add_beveled_box(part, (local_cx - door_w * 0.5 + stile_w * 0.5, 0.0, 0.0), (stile_w, door_h, door_t), bevel=0.0022, mat=frame_mat)
    add_beveled_box(part, (local_cx + door_w * 0.5 - stile_w * 0.5, 0.0, 0.0), (stile_w, door_h, door_t), bevel=0.0022, mat=frame_mat)
    add_beveled_box(part, (local_cx, door_h * 0.5 - rail_h * 0.5, 0.0), (inner_w + 0.002, rail_h, door_t), bevel=0.0020, mat=frame_mat)
    add_beveled_box(part, (local_cx, -door_h * 0.5 + rail_h * 0.5, 0.0), (inner_w + 0.002, rail_h, door_t), bevel=0.0020, mat=frame_mat)

    # Individual separated horizontal slats with open air gaps between them
    n = max(3, n_slats)
    pitch = inner_h / n
    slat_h = pitch * slat_fill_ratio
    slat_t = door_t * 0.72
    y_bot = -inner_h * 0.5
    for i in range(n):
        sy = y_bot + (i + 0.5) * pitch
        add_beveled_box(
            part,
            (local_cx, sy, 0.0),
            (inner_w + 0.002, slat_h, slat_t),
            bevel=0.0018,
            mat=slat_mat,
            uv_offset=(0.0, (i * 0.19) % 1.0),
        )


def add_vent_slot_door(
    part: Dict[str, Any],
    local_cx: float,
    door_w: float,
    door_h: float,
    door_t: float,
    n_slots: int = 2,
    mat: str = "wood_front",
):
    """
    Build a TRUE open vertical-slit cutout door (Skyline 009/010, Minimal 013/014/015,
    Tower 019/020, Axis 031/032): solid top/bottom rails + vertical panel strips
    separated by real see-through vertical ventilation slits!
    """
    rail_h = max(0.045, min(0.090, door_h * 0.115))
    inner_h = max(0.08, door_h - rail_h * 2.0)
    slot_w = max(0.011, min(0.020, door_w * 0.068))
    n_strips = n_slots + 1
    strip_w = (door_w - n_slots * slot_w) / n_strips

    # Top & bottom solid horizontal rails
    add_beveled_box(part, (local_cx, door_h * 0.5 - rail_h * 0.5, 0.0), (door_w, rail_h, door_t), bevel=0.0022, mat=mat)
    add_beveled_box(part, (local_cx, -door_h * 0.5 + rail_h * 0.5, 0.0), (door_w, rail_h, door_t), bevel=0.0022, mat=mat)

    # Vertical wooden mullions between open vertical slots
    cur_x = local_cx - door_w * 0.5
    for i in range(n_strips):
        cx_strip = cur_x + strip_w * 0.5
        add_beveled_box(
            part,
            (cx_strip, 0.0, 0.0),
            (strip_w, inner_h + 0.002, door_t),
            bevel=0.0018,
            mat=mat,
            uv_offset=((i * 0.31) % 1.0, 0.0),
        )
        cur_x += strip_w + slot_w


def add_grooved_door_panel(
    part: Dict[str, Any],
    local_cx: float,
    door_w: float,
    door_h: float,
    door_t: float,
    sections: int = 4,
    mat: str = "wood_front",
):
    """Build a horizontally paneled white/painted door with crisp bevel V-grooves (Rune 006, Thyme 035)."""
    gap = 0.0032
    sec_h = (door_h - gap * (sections - 1)) / sections
    # Thin rear backing plate keeping door completely light-tight behind grooves
    add_box(part, (local_cx, 0.0, -door_t * 0.25), (door_w * 0.99, door_h * 0.99, door_t * 0.45), mat="shadow_dark")
    y_top = door_h * 0.5
    for i in range(sections):
        cy = y_top - i * (sec_h + gap) - sec_h * 0.5
        add_beveled_box(
            part,
            (local_cx, cy, door_t * 0.08),
            (door_w, sec_h, door_t * 0.84),
            bevel=0.0028,
            mat=mat,
            uv_offset=(0.0, (i * 0.23) % 1.0),
        )


def add_x_brace_farmhouse_door(
    part: Dict[str, Any],
    local_cx: float,
    door_w: float,
    door_h: float,
    door_t: float,
    frame_mat: str = "wood_accent",
    panel_mat: str = "wood_dark_panel",
):
    """
    Build an authentic Willowbrook Farmhouse door: recessed dark charcoal backing panel
    surrounded by chunky distressed-white perimeter stiles/rails and continuous smooth
    diagonal white X-brace beams!
    """
    # Recessed dark backing panel
    add_beveled_box(part, (local_cx, 0.0, -door_t * 0.14), (door_w * 0.96, door_h * 0.96, door_t * 0.65), bevel=0.002, mat=panel_mat)

    # Chunky white perimeter stiles & rails projecting forward
    stile = max(0.036, min(0.062, door_w * 0.145))
    rail = max(0.038, min(0.062, door_h * 0.090))
    trim_t = door_t * 0.52
    trim_z = door_t * 0.26

    add_beveled_box(part, (local_cx - door_w * 0.5 + stile * 0.5, 0.0, trim_z), (stile, door_h, trim_t), bevel=0.0022, mat=frame_mat)
    add_beveled_box(part, (local_cx + door_w * 0.5 - stile * 0.5, 0.0, trim_z), (stile, door_h, trim_t), bevel=0.0022, mat=frame_mat)
    add_beveled_box(part, (local_cx, door_h * 0.5 - rail * 0.5, trim_z), (door_w - stile * 1.9, rail, trim_t), bevel=0.0022, mat=frame_mat)
    add_beveled_box(part, (local_cx, -door_h * 0.5 + rail * 0.5, trim_z), (door_w - stile * 1.9, rail, trim_t), bevel=0.0022, mat=frame_mat)

    # Two continuous smooth diagonal white X-brace beams spanning corner-to-corner inside frame
    ix = door_w * 0.5 - stile * 0.72
    iy = door_h * 0.5 - rail * 0.72
    brace_w = max(0.028, min(0.044, door_w * 0.095))
    add_slanted_beam(part, (local_cx - ix, -iy), (local_cx + ix, iy), brace_w, trim_z - 0.001, trim_t * 0.84, mat=frame_mat)
    add_slanted_beam(part, (local_cx - ix, iy), (local_cx + ix, -iy), brace_w, trim_z - 0.001, trim_t * 0.84, mat=frame_mat)


def add_glass_framed_door(
    part: Dict[str, Any],
    local_cx: float,
    door_w: float,
    door_h: float,
    door_t: float,
    frame_mat: str = "wood_front",
    glass_mat: str = "glass_clear",
):
    """Build a wooden perimeter frame door with a REAL transparent tempered glass pane inside (Shelvo 030)."""
    stile = max(0.028, min(0.044, door_w * 0.13))
    rail = max(0.032, min(0.048, door_h * 0.055))
    inner_w = max(0.04, door_w - stile * 2.0)
    inner_h = max(0.08, door_h - rail * 2.0)

    # Perimeter oak stiles & rails
    add_beveled_box(part, (local_cx - door_w * 0.5 + stile * 0.5, 0.0, 0.0), (stile, door_h, door_t), bevel=0.0022, mat=frame_mat)
    add_beveled_box(part, (local_cx + door_w * 0.5 - stile * 0.5, 0.0, 0.0), (stile, door_h, door_t), bevel=0.0022, mat=frame_mat)
    add_beveled_box(part, (local_cx, door_h * 0.5 - rail * 0.5, 0.0), (inner_w + 0.002, rail, door_t), bevel=0.0022, mat=frame_mat)
    add_beveled_box(part, (local_cx, -door_h * 0.5 + rail * 0.5, 0.0), (inner_w + 0.002, rail, door_t), bevel=0.0022, mat=frame_mat)

    # Recessed clear architectural glass sheet
    add_box(part, (local_cx, 0.0, 0.0), (inner_w + 0.006, inner_h + 0.006, 0.0045), mat=glass_mat)


def add_mirror_framed_door(
    part: Dict[str, Any],
    local_cx: float,
    door_w: float,
    door_h: float,
    door_t: float,
    frame_mat: str = "wood_front",
    mirror_mat: str = "mirror_silver",
):
    """Build a solid wood framed dressing-mirror door with gleaming reflective mirror face (Zest Style 016)."""
    # Solid wooden door backing
    add_beveled_box(part, (local_cx, 0.0, -door_t * 0.12), (door_w, door_h, door_t * 0.78), bevel=0.0022, mat=frame_mat)
    # Raised wood perimeter trim around mirror
    rim_x = max(0.022, min(0.036, door_w * 0.10))
    rim_y = max(0.026, min(0.042, door_h * 0.055))
    inner_w = max(0.05, door_w - rim_x * 2.0)
    inner_h = max(0.10, door_h - rim_y * 2.0)
    fz = door_t * 0.34
    add_beveled_box(part, (local_cx - door_w * 0.5 + rim_x * 0.5, 0.0, fz), (rim_x, door_h, 0.007), bevel=0.0018, mat=frame_mat)
    add_beveled_box(part, (local_cx + door_w * 0.5 - rim_x * 0.5, 0.0, fz), (rim_x, door_h, 0.007), bevel=0.0018, mat=frame_mat)
    add_beveled_box(part, (local_cx, door_h * 0.5 - rim_y * 0.5, fz), (inner_w, rim_y, 0.007), bevel=0.0018, mat=frame_mat)
    add_beveled_box(part, (local_cx, -door_h * 0.5 + rim_y * 0.5, fz), (inner_w, rim_y, 0.007), bevel=0.0018, mat=frame_mat)
    # High-reflectivity silver mirror sheet inset flush inside frame
    add_box(part, (local_cx, 0.0, fz - 0.001), (inner_w - 0.002, inner_h - 0.002, 0.004), mat=mirror_mat)


def add_quilted_grid_panel(
    part: Dict[str, Any],
    center: Vec3,
    width: float,
    height: float,
    cols: int,
    rows: int,
    mat: str = "fabric_quilted",
    seam_mat: str = "shadow_dark",
    cushion_depth: float = 0.008,
):
    """Build a grid of individually beveled raised square tufted/quilted cushions (Zest 016 & 017)."""
    cx, cy, cz = center
    gap = 0.0038
    # Dark stitched seam backing
    add_box(part, (cx, cy, cz + 0.001), (width, height, 0.0025), mat=seam_mat)
    cw = (width - gap * (cols + 1)) / cols
    ch = (height - gap * (rows + 1)) / rows
    x0 = cx - width * 0.5 + gap + cw * 0.5
    y0 = cy - height * 0.5 + gap + ch * 0.5
    for r in range(rows):
        for c in range(cols):
            add_beveled_box(
                part,
                (x0 + c * (cw + gap), y0 + r * (ch + gap), cz + cushion_depth * 0.5),
                (cw, ch, cushion_depth),
                bevel=min(0.0045, cw * 0.14, ch * 0.14),
                mat=mat,
                uv_offset=((c * 0.27) % 1.0, (r * 0.31) % 1.0),
            )


def add_zest_quilted_door(
    part: Dict[str, Any],
    local_cx: float,
    door_w: float,
    door_h: float,
    door_t: float,
    frame_mat: str = "wood_front",
    grid_cols: int = 3,
    grid_rows: int = 5,
):
    """
    Build a Zest Style/Chic door: dark wenge outer frame + upper ~64% quilted dark
    charcoal fabric/leather square grid + lower ~36% woven basketweave dark wood panel.
    """
    add_beveled_box(part, (local_cx, 0.0, 0.0), (door_w, door_h, door_t), bevel=0.0022, mat=frame_mat)
    margin = max(0.016, min(0.026, door_w * 0.08))
    inner_w = max(0.06, door_w - margin * 2.0)
    inner_h = max(0.12, door_h - margin * 2.0)
    split_ratio = 0.64
    upper_h = inner_h * split_ratio - 0.006
    lower_h = inner_h * (1.0 - split_ratio) - 0.006
    upper_cy = door_h * 0.5 - margin - upper_h * 0.5
    lower_cy = -door_h * 0.5 + margin + lower_h * 0.5
    fz = door_t * 0.5

    # Upper tufted/quilted charcoal grid
    add_quilted_grid_panel(
        part,
        (local_cx, upper_cy, fz),
        inner_w,
        upper_h,
        cols=grid_cols,
        rows=grid_rows,
        mat="fabric_quilted",
    )
    # Lower woven basketweave panel
    add_beveled_box(part, (local_cx, lower_cy, fz + 0.003), (inner_w, lower_h, 0.006), bevel=0.002, mat="wood_woven")
    # Horizontal wood divider rail between upper quilted and lower woven sections
    mid_y = lower_cy + lower_h * 0.5 + 0.006
    add_beveled_box(part, (local_cx, mid_y, fz + 0.003), (inner_w + 0.004, 0.012, 0.007), bevel=0.0015, mat=frame_mat)
