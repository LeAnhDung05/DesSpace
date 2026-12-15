"""
DeSpace 3D Studio v4.0 — High-Detail Parametric Furniture Geometry & Articulated Part Builders.

Constructs multi-material, studio-grade furniture architectures (hollow carcasses,
beveled panels, splayed tapered legs, open louver/vent cutouts, clear glass doors,
reflective silver mirrors, quilted cushions, farmhouse X-braces, barn door track &
rollers, authentic handles/knobs/locks/hinges, and smooth articulated animations).
"""

import re
from typing import Dict, Any, Tuple, List, Optional

from desktop_app.core.mesh_primitives import (
    add_box,
    add_beveled_box,
    add_cylinder,
    add_tapered_prism_leg,
    add_slanted_beam,
    add_bar_handle,
    add_curved_bow_handle,
    add_cup_pull,
    add_round_knob,
    add_keyhole_lock,
    add_wood_block_handle,
    add_cup_hinge,
    add_barn_track_rail,
    add_barn_door_hangers,
    add_open_louver_door,
    add_vent_slot_door,
    add_grooved_door_panel,
    add_x_brace_farmhouse_door,
    add_glass_framed_door,
    add_mirror_framed_door,
    add_quilted_grid_panel,
    add_zest_quilted_door,
)
from desktop_app.core.product_blueprints import get_sku_blueprint


class FurnitureGeometryMixin:
    """Mixin providing high-detail multi-material procedural furniture meshes and articulated parts."""

    # Legacy UV Presets preserved for backwards compatibility with single-atlas callers
    UV_FRONT = (0.03, 0.03, 0.47, 0.47)
    UV_BACK = (0.53, 0.03, 0.97, 0.47)
    UV_SIDE = (0.03, 0.53, 0.47, 0.97)
    UV_TOP = (0.53, 0.53, 0.82, 0.82)
    UV_INTERIOR = (0.57, 0.87, 0.70, 0.98)
    UV_SLAT = (0.74, 0.87, 0.83, 0.98)
    UV_METAL = (0.88, 0.88, 0.98, 0.98)

    @staticmethod
    def _new_part(
        name: str,
        pivot: Tuple[float, float, float] = (0.0, 0.0, 0.0),
        interactive: Optional[Dict[str, Any]] = None,
    ) -> Dict[str, Any]:
        return {
            "name": name,
            "pivot": [float(pivot[0]), float(pivot[1]), float(pivot[2])],
            "positions": [],
            "normals": [],
            "uvs": [],
            "indices": [],
            "submeshes": {},
            "interactive": interactive,
        }

    @staticmethod
    def _flatten_parts(parts: List[Dict[str, Any]]) -> Tuple[List[float], List[float], List[float], List[int]]:
        """Merge articulated multi-material parts into world-space geometry arrays for bounds & legacy exports."""
        all_p: List[float] = []
        all_n: List[float] = []
        all_uv: List[float] = []
        all_idx: List[int] = []
        for part in parts:
            px, py, pz = part["pivot"]
            submeshes = part.get("submeshes") or {}
            buckets = list(submeshes.values()) if submeshes else [part]
            for buf in buckets:
                p = buf.get("positions") or []
                idx = buf.get("indices") or []
                if not p or not idx:
                    continue
                v_offset = len(all_p) // 3
                for i in range(0, len(p), 3):
                    all_p.extend((p[i] + px, p[i + 1] + py, p[i + 2] + pz))
                all_n.extend(buf.get("normals") or [])
                all_uv.extend(buf.get("uvs") or [])
                all_idx.extend(idx_val + v_offset for idx_val in idx)
        return all_p, all_n, all_uv, all_idx

    def _add_box(
        self,
        positions: List[float],
        normals: List[float],
        uvs: List[float],
        indices: List[int],
        center: Tuple[float, float, float],
        size: Tuple[float, float, float],
        uv_rect: Tuple[float, float, float, float] = (0.02, 0.02, 0.48, 0.48),
    ):
        """Legacy flat-array box helper preserved for unit test & caller backwards compatibility."""
        cx, cy, cz = center
        sx, sy, sz = size[0] / 2.0, size[1] / 2.0, size[2] / 2.0
        u0, v0, u1, v1 = uv_rect
        faces = [
            ([(cx - sx, cy - sy, cz + sz), (cx + sx, cy - sy, cz + sz), (cx + sx, cy + sy, cz + sz), (cx - sx, cy + sy, cz + sz)], (0.0, 0.0, 1.0)),
            ([(cx + sx, cy - sy, cz - sz), (cx - sx, cy - sy, cz - sz), (cx - sx, cy + sy, cz - sz), (cx + sx, cy + sy, cz - sz)], (0.0, 0.0, -1.0)),
            ([(cx - sx, cy + sy, cz + sz), (cx + sx, cy + sy, cz + sz), (cx + sx, cy + sy, cz - sz), (cx - sx, cy + sy, cz - sz)], (0.0, 1.0, 0.0)),
            ([(cx - sx, cy - sy, cz - sz), (cx + sx, cy - sy, cz - sz), (cx + sx, cy - sy, cz + sz), (cx - sx, cy - sy, cz + sz)], (0.0, -1.0, 0.0)),
            ([(cx + sx, cy - sy, cz + sz), (cx + sx, cy - sy, cz - sz), (cx + sx, cy + sy, cz - sz), (cx + sx, cy + sy, cz + sz)], (1.0, 0.0, 0.0)),
            ([(cx - sx, cy - sy, cz - sz), (cx - sx, cy - sy, cz + sz), (cx - sx, cy + sy, cz + sz), (cx - sx, cy + sy, cz - sz)], (-1.0, 0.0, 0.0)),
        ]
        face_uvs = [(u0, v1), (u1, v1), (u1, v0), (u0, v0)]
        for verts, norm in faces:
            start_idx = len(positions) // 3
            for i, v in enumerate(verts):
                positions.extend(v)
                normals.extend(norm)
                uvs.extend(face_uvs[i])
            indices.extend([start_idx, start_idx + 1, start_idx + 2, start_idx, start_idx + 2, start_idx + 3])

    # -------------------------------------------------------------------------
    # Architectural Spec Parsing (SKU Blueprint First -> Bilingual Heuristic Fallback)
    # -------------------------------------------------------------------------
    @staticmethod
    def _parse_part_spec(
        name: str,
        w: float,
        d: float,
        h: float,
        arch: str,
        description: str = "",
        sku: str = "",
    ) -> Dict[str, Any]:
        bp = get_sku_blueprint(sku)
        if bp is not None:
            spec = dict(bp)
            spec.setdefault("door_count", 0)
            spec.setdefault("drawer_count", 0)
            spec.setdefault("shelf_count", 4)
            spec.setdefault("has_sliding_door", False)
            spec.setdefault("door_style", "smooth")
            spec.setdefault("bookcase_mode", "open_shelving")
            spec.setdefault("external_drawer", False)
            spec.setdefault("open_center_niche", False)
            return spec

        clean_name = re.sub(r"<[^>]+>", " ", name or "").lower()
        clean_desc = re.sub(r"<[^>]+>", " ", description or "").lower()
        combined = f"{clean_name} {clean_desc}"

        door_match = (
            re.search(r"(\d+)\s*cánh\s*cửa", combined)
            or re.search(r"(\d+)\s*(?:cánh|canh|doors?)\b", combined)
        )
        drawer_match = (
            re.search(r"(\d+)\s*ngăn\s*kéo", combined)
            or re.search(r"(\d+)\s*(?:ngăn kéo|ngan keo|hộc kéo|drawers?)\b", combined)
        )
        shelf_match = (
            re.search(r"(\d+)\s*ngăn\s*kệ", combined)
            or re.search(r"(\d+)\s*(?:tầng kệ|tầng|shelves?)\b", combined)
        )

        door_count = int(door_match.group(1)) if door_match else None
        drawer_count = int(drawer_match.group(1)) if drawer_match else None
        shelf_count = int(shelf_match.group(1)) if shelf_match else None

        has_sliding_door = any(k in combined for k in ["cánh lùa", "canh lua", "barn door", "cửa lùa", "sliding"])
        combined_no_zero_drawer = re.sub(r"\b0\s*(?:ngăn kéo|ngan keo|drawers?)\b", " ", combined)
        has_drawer_kw = any(k in combined_no_zero_drawer for k in ["ngăn kéo", "ngan keo", "hộc kéo", "drawer"])
        has_door_kw = any(k in clean_name for k in ["cánh", "canh", "cửa", "door", "tủ"])

        # Door front style from architectural cues
        if any(k in combined for k in ["farmhouse", "chữ x", "cross brace", "willowbrook"]):
            door_style = "x_brace_farmhouse"
        elif any(k in combined for k in ["cánh kính", "glass door", "shelvo"]):
            door_style = "glass_window"
        elif any(k in combined for k in ["gương soi", "tích hợp gương", "mirror"]):
            door_style = "zest_mirror_combo"
        elif any(k in combined for k in ["skyline", "tower", "axis", "minimal"]):
            door_style = "vertical_slots"
        elif any(k in combined for k in ["ever fresh", "vàng & nâu", "two-tone"]):
            door_style = "louver_two_tone"
        elif (
            re.search(r"\b(?:louver(?:ed)?|slats?|slatted|nan|chớp)\b", combined)
            or any(k in combined for k in ["cánh chớp", "metro"])
        ):
            door_style = "louver_open"
        elif any(k in combined for k in ["zest", "ô vuông", "nổi ô"]):
            door_style = "zest_quilted"
        elif any(k in combined for k in ["rune", "thyme"]):
            door_style = "grooved_4"
        else:
            door_style = "smooth"

        bookcase_mode = "open_shelving"
        if arch == "chest_of_drawers":
            if drawer_count is None:
                drawer_count = 6 if w >= 1.05 else (5 if h >= 1.1 else 4)
            door_count = 1 if has_sliding_door else 0
        elif arch == "bookcase":
            if any(k in combined for k in ["chữ a", "dáng thang", "ladder", "a-frame", "stair"]):
                bookcase_mode = "ladder_a_frame"
                door_count = 0
                drawer_count = 0
            elif door_count is None:
                if any(k in combined for k in ["trưng bày", "cánh kính", "tủ sách", "cánh tủ", "khóa"]):
                    door_count = 2 if any(k in combined for k in ["2", "trưng bày", "cánh kính", "tủ sách"]) else 0
                else:
                    door_count = 0
            if drawer_count is None:
                drawer_count = 1 if has_drawer_kw else 0
            if bookcase_mode != "ladder_a_frame":
                if door_count > 0 and door_style == "glass_window":
                    bookcase_mode = "glass_upper_wood_lower"
                elif door_count > 0 and h >= 1.25:
                    bookcase_mode = "aura_asymmetric"
                else:
                    bookcase_mode = "open_shelving"
        elif arch == "wardrobe":
            if door_count is None:
                door_count = 4 if (w >= 1.18 and "4" in combined) else (3 if w >= 1.08 else 2)
            if drawer_count is None:
                drawer_count = 1 if has_drawer_kw else 0
        else:
            if door_count is None:
                if has_door_kw:
                    door_count = 4 if (h >= 1.20 and w >= 1.05 and "4" in combined) else (3 if w >= 0.95 else 2)
                else:
                    door_count = 2
            if drawer_count is None:
                drawer_count = 1 if has_drawer_kw else 0

        has_hidden_drawer_kw = any(
            k in combined_no_zero_drawer
            for k in ["ngăn kéo ẩn", "ngan keo an", "hidden drawer", "bảo mật", "vault"]
        )
        external_drawer = arch == "shoe_cabinet" and drawer_count > 0 and not has_hidden_drawer_kw
        open_center_niche = arch in ("shoe_cabinet", "wardrobe", "cabinet") and door_count == 4 and h >= 1.25 and w < 1.30

        return {
            "door_count": max(0, min(10, door_count or 0)),
            "drawer_count": max(0, min(8, drawer_count or 0)),
            "shelf_count": max(2, min(9, shelf_count)) if shelf_count else None,
            "has_sliding_door": has_sliding_door,
            "door_style": door_style,
            "bookcase_mode": bookcase_mode,
            "external_drawer": external_drawer,
            "open_center_niche": open_center_niche,
            "handle_style": "none" if door_style in ("louver_open", "louver_two_tone", "vertical_slots") else "bar_u",
            "handle_orient": "v",
            "handle_pos": "mid_center_pair",
            "handle_mat": "metal_black",
            "leg_style": "splayed_square" if arch in ("shoe_cabinet", "cabinet", "chest_of_drawers") else "plinth",
            "leg_mat": "metal_black",
        }

    def _build_articulated_parts(
        self,
        category: str,
        name: str,
        width: float,
        depth: float,
        height: float,
        description: str = "",
        sku: str = "",
    ) -> List[Dict[str, Any]]:
        """
        Build multi-part, multi-material furniture hierarchy (static hollow Carcass +
        interior shelves/rail + individual pivoted Doors & sliding Drawers in local hinge/track space).
        """
        bp = get_sku_blueprint(sku)
        arch = bp["archetype"] if (bp and bp.get("archetype")) else self._resolve_archetype(category, name, description)

        if arch in ("sofa", "chair", "table", "bed", "lamp"):
            part = self._new_part(name or arch)
            if arch == "sofa":
                self._populate_sofa_part(part, width, depth, height)
            elif arch == "chair":
                self._populate_chair_part(part, width, depth, height)
            elif arch == "table":
                self._populate_table_part(part, width, depth, height)
            elif arch == "bed":
                self._populate_bed_part(part, width, depth, height)
            else:
                self._populate_lamp_part(part, width, depth, height)
            return [part]

        spec = self._parse_part_spec(f"{category} {name}", width, depth, height, arch, description=description, sku=sku)
        if arch == "shoe_cabinet":
            return self._build_shoe_cabinet_parts(width, depth, height, spec)
        if arch == "wardrobe":
            return self._build_wardrobe_parts(width, depth, height, spec)
        if arch == "bookcase":
            return self._build_bookcase_parts(width, depth, height, spec)
        if arch == "chest_of_drawers":
            return self._build_chest_of_drawers_parts(width, depth, height, spec)
        return self._build_cabinet_parts(width, depth, height, spec, name)

    def _build_geometry(
        self, category: str, width: float, depth: float, height: float
    ) -> Tuple[List[float], List[float], List[float], List[int]]:
        """Generate flattened world-space vertices, normals, UVs, indices resting on Y=0."""
        parts = self._build_articulated_parts(category, category, width, depth, height)
        return self._flatten_parts(parts)

    # -------------------------------------------------------------------------
    # Shared Base / Legs, Hollow Carcass, Door & Drawer Builders
    # -------------------------------------------------------------------------
    def _resolve_leg_height(self, h: float, spec: Dict[str, Any], default_ratio: float = 0.085) -> float:
        raw_m = spec.get("leg_height_m")
        if raw_m is not None:
            return max(0.020, min(h * 0.22, float(raw_m)))
        return max(0.025, min(0.13, h * default_ratio))

    def _add_base_and_legs(
        self,
        carcass: Dict[str, Any],
        w: float,
        d: float,
        leg_h: float,
        leg_style: str = "splayed_square",
        side_t: float = 0.019,
        leg_mat: str = "metal_black",
        center_legs: int = 0,
    ):
        """Construct photo-accurate legs/plinth resting strictly at Y=0.0."""
        if leg_h <= 0.004:
            return

        if leg_style == "plinth":
            add_beveled_box(carcass, (0.0, leg_h * 0.5, -0.008), (w * 0.96, leg_h, d * 0.92), bevel=0.002, mat=leg_mat)
            return

        if leg_style == "arched_plinth":
            # Sculpted side plinth feet + recessed decorative arched front valance (Regal 040)
            foot_w = max(0.055, w * 0.065)
            add_beveled_box(carcass, (-w * 0.485 + foot_w * 0.5, leg_h * 0.5, -0.004), (foot_w, leg_h, d * 0.94), bevel=0.002, mat=leg_mat)
            add_beveled_box(carcass, (w * 0.485 - foot_w * 0.5, leg_h * 0.5, -0.004), (foot_w, leg_h, d * 0.94), bevel=0.002, mat=leg_mat)
            add_box(carcass, (0.0, leg_h * 0.5, -d * 0.43), (w * 0.88, leg_h, 0.018), mat=leg_mat)
            apron_h = leg_h * 0.55
            add_beveled_box(carcass, (0.0, leg_h - apron_h * 0.5, d * 0.43), (w * 0.90, apron_h, 0.020), bevel=0.002, mat=leg_mat)
            return

        if leg_style == "corner_posts":
            post_w = max(0.036, min(0.052, min(w, d) * 0.115))
            ox = w * 0.48 - post_w * 0.5
            oz = d * 0.46 - post_w * 0.5
            for lx in (-ox, ox):
                for lz in (-oz, oz):
                    add_beveled_box(carcass, (lx, leg_h * 0.5, lz), (post_w, leg_h, post_w), bevel=0.0022, mat=leg_mat)
            if w >= 1.0 or center_legs > 0:
                add_box(carcass, (0.0, leg_h * 0.5, 0.0), (post_w * 0.72, leg_h, post_w * 0.72), mat="metal_black")
            return

        if leg_style == "side_panel_legs":
            shell_w = w * 0.985
            add_beveled_box(carcass, (-shell_w * 0.5 + side_t * 0.5, leg_h * 0.5, -0.006), (side_t, leg_h, d * 0.95), bevel=0.002, mat=leg_mat)
            add_beveled_box(carcass, (shell_w * 0.5 - side_t * 0.5, leg_h * 0.5, -0.006), (side_t, leg_h, d * 0.95), bevel=0.002, mat=leg_mat)
            add_box(carcass, (0.0, leg_h * 0.65, -d * 0.44), (shell_w - side_t * 2.0, leg_h * 0.70, 0.016), mat=leg_mat)
            return

        if leg_style == "short_round":
            r_top = min(0.023, min(w, d) * 0.055)
            r_bot = r_top * 0.86
            ox = w * 0.41
            oz = d * 0.36
            for lx in (-ox, ox):
                for lz in (-oz, oz):
                    add_cylinder(carcass, (lx, 0.0, lz), (lx, leg_h, lz), r_bot, r_top, segments=14, mat=leg_mat)
            if center_legs >= 1 or w >= 0.98:
                add_cylinder(carcass, (0.0, 0.0, 0.0), (0.0, leg_h, 0.0), r_bot, r_top, segments=12, mat=leg_mat)
            return

        if leg_style == "low_block":
            fw = max(0.036, min(0.056, w * 0.075))
            fd = max(0.036, min(0.054, d * 0.14))
            ox = w * 0.43 - fw * 0.25
            oz = d * 0.39 - fd * 0.25
            for lx in (-ox, ox):
                for lz in (-oz, oz):
                    add_beveled_box(carcass, (lx, leg_h * 0.5, lz), (fw, leg_h, fd), bevel=0.002, mat=leg_mat)
            return

        if leg_style == "splayed_round":
            r_top = min(0.022, min(w, d) * 0.052)
            r_bot = r_top * 0.58
            ox = w * 0.40
            oz = d * 0.35
            splay_x = min(0.024, leg_h * 0.20)
            splay_z = min(0.015, leg_h * 0.13)
            for sx in (-1.0, 1.0):
                for sz in (-1.0, 1.0):
                    add_cylinder(
                        carcass,
                        (sx * (ox + splay_x), 0.0, sz * (oz + splay_z)),
                        (sx * ox, leg_h, sz * oz),
                        r_bot,
                        r_top,
                        segments=14,
                        mat=leg_mat,
                    )
            if center_legs >= 2:
                for sz in (-oz * 0.65, oz * 0.65):
                    add_cylinder(carcass, (0.0, 0.0, sz), (0.0, leg_h, sz), r_bot * 0.9, r_top * 0.9, segments=12, mat=leg_mat)
            elif center_legs == 1 or w >= 0.98:
                add_cylinder(carcass, (0.0, 0.0, 0.0), (0.0, leg_h, 0.0), r_bot * 0.9, r_top * 0.9, segments=12, mat=leg_mat)
            return

        # Default: "splayed_square" (Metro 001/002, Slate 003/004, Rune 006)
        top_sz = max(0.028, min(0.044, min(w, d) * 0.095))
        bot_sz = top_sz * 0.62
        ox = w * 0.41
        oz = d * 0.36
        splay_x = min(0.024, leg_h * 0.20)
        splay_z = min(0.014, leg_h * 0.13)
        for sx in (-1.0, 1.0):
            for sz in (-1.0, 1.0):
                add_tapered_prism_leg(
                    carcass,
                    (sx * (ox + splay_x), 0.0, sz * (oz + splay_z)),
                    (sx * ox, leg_h, sz * oz),
                    (bot_sz, bot_sz),
                    (top_sz, top_sz),
                    mat=leg_mat,
                )
        n_mid = center_legs if center_legs > 0 else (2 if w >= 0.98 else 0)
        if n_mid >= 2:
            for sz in (-oz * 0.65, oz * 0.65):
                add_tapered_prism_leg(carcass, (0.0, 0.0, sz), (0.0, leg_h, sz), (bot_sz * 0.85, bot_sz * 0.85), (top_sz * 0.85, top_sz * 0.85), mat=leg_mat)
        elif n_mid == 1:
            add_tapered_prism_leg(carcass, (0.0, 0.0, 0.0), (0.0, leg_h, 0.0), (bot_sz * 0.85, bot_sz * 0.85), (top_sz * 0.85, top_sz * 0.85), mat=leg_mat)

    def _add_hollow_carcass(
        self,
        carcass: Dict[str, Any],
        w: float,
        d: float,
        base_y: float,
        body_h: float,
        top_t: float = 0.022,
        side_t: float = 0.018,
        back_t: float = 0.012,
        recess_front: float = 0.018,
        top_mat: str = "wood_primary_h",
        side_mat: str = "wood_primary",
        interior_mat: str = "wood_interior",
        thick_top: bool = False,
    ):
        """Construct a true hollow 5-sided beveled outer cabinet shell so opened doors reveal interior depth."""
        shell_w = w * 0.96 if thick_top else w * 0.985
        shell_d = max(0.08, d - recess_front)
        shell_zc = -recess_front * 0.5
        top_w = w if thick_top else shell_w
        top_d = d + (0.014 if thick_top else 0.002)

        # Bottom floor panel + interior floor liner
        add_beveled_box(carcass, (0.0, base_y + side_t * 0.5, shell_zc), (shell_w, side_t, shell_d), bevel=0.002, mat=side_mat)
        inner_w = max(0.05, shell_w - side_t * 2.0)
        add_box(carcass, (0.0, base_y + side_t + 0.001, shell_zc), (inner_w - 0.002, 0.002, max(0.04, shell_d - back_t - 0.006)), mat=interior_mat)

        # Top cap / overhanging thick tabletop
        add_beveled_box(
            carcass,
            (0.0, base_y + body_h + top_t * 0.5, 0.003 if thick_top else 0.0),
            (top_w, top_t, top_d),
            bevel=0.0034 if thick_top else 0.0024,
            mat=top_mat,
        )

        # Left & Right beveled outer side panels
        add_beveled_box(carcass, (-shell_w * 0.5 + side_t * 0.5, base_y + body_h * 0.5, shell_zc), (side_t, body_h, shell_d), bevel=0.0022, mat=side_mat)
        add_beveled_box(carcass, (shell_w * 0.5 - side_t * 0.5, base_y + body_h * 0.5, shell_zc), (side_t, body_h, shell_d), bevel=0.0022, mat=side_mat)

        # Recessed back board (outer back wood + inner interior finish)
        back_z = -d * 0.5 + back_t * 0.5
        add_box(carcass, (0.0, base_y + body_h * 0.5, back_z - 0.001), (inner_w + 0.004, max(0.04, body_h - side_t * 0.5), back_t * 0.55), mat=side_mat)
        add_box(carcass, (0.0, base_y + body_h * 0.5, back_z + back_t * 0.28), (inner_w, max(0.04, body_h - side_t), back_t * 0.45), mat=interior_mat)

    def _attach_door_hardware(
        self,
        part: Dict[str, Any],
        is_left: bool,
        door_w: float,
        door_h: float,
        door_t: float,
        handle_style: str = "bar_u",
        handle_orient: str = "v",
        handle_pos: str = "mid_center_pair",
        handle_mat: str = "metal_black",
        has_lock: bool = False,
    ):
        """Mount photo-accurate handles, knobs, wood pulls, and keyhole locks onto a hinged door."""
        fz = door_t * 0.5
        local_cx = door_w * 0.5 if is_left else -door_w * 0.5
        edge_x = door_w * 0.87 if is_left else -door_w * 0.87

        # Resolve Y position from handle_pos
        if handle_pos == "top_center":
            hx, hy = local_cx, door_h * 0.39
        elif handle_pos == "upper_center_pair":
            hx, hy = edge_x, door_h * 0.34
        elif handle_pos == "bottom_center_pair":
            hx, hy = edge_x, -door_h * 0.38
        elif handle_pos == "top_edge_pair":
            hx, hy = edge_x, door_h * 0.36
        else:  # "mid_center_pair"
            hx, hy = edge_x, 0.0

        if handle_style == "none":
            pass
        elif handle_style == "bar_u":
            if handle_orient == "h":
                hlen = min(0.15, max(0.085, door_w * 0.38))
                add_bar_handle(part, (hx, hy, fz), length=hlen, orientation="h", mat=handle_mat, standoff=0.021, thickness=0.008)
            else:
                hlen = min(0.22, max(0.075, door_h * (0.14 if door_h > 1.2 else 0.24)))
                add_bar_handle(part, (hx, hy, fz), length=hlen, orientation="v", mat=handle_mat, standoff=0.021, thickness=0.008)
        elif handle_style == "bow_arc":
            hlen = min(0.155, max(0.10, door_h * 0.13)) if handle_orient == "v" else min(0.15, door_w * 0.36)
            add_curved_bow_handle(part, (hx, hy, fz), length=hlen, orientation=handle_orient, mat=handle_mat, arch_depth=0.022, radius=0.0044)
        elif handle_style == "wood_block":
            hlen = min(0.22, max(0.14, door_h * 0.13))
            add_wood_block_handle(part, (hx, hy, fz), width=0.022, height=hlen, depth=0.015, mat=handle_mat)
        elif handle_style == "knob_round":
            add_round_knob(part, (hx, hy, fz), radius=0.0125, depth=0.019, mat=handle_mat, collar_mat="metal_chrome" if handle_mat == "metal_black" else None)

        if has_lock:
            lx = edge_x
            ly = -0.145 if door_h > 0.80 else door_h * 0.34
            add_keyhole_lock(part, (lx, ly, fz), radius=0.010, mat="metal_chrome")

    def _add_hinged_door_part(
        self,
        index_num: int,
        label: str,
        hinge_side: str,  # "L" or "R"
        center_x: float,
        center_y: float,
        front_z: float,
        door_w: float,
        door_h: float,
        door_t: float = 0.016,
        door_style: str = "smooth",
        door_mat: str = "wood_primary",
        louver_slats: int = 0,
        handle_style: str = "bar_u",
        handle_orient: str = "v",
        handle_pos: str = "mid_center_pair",
        handle_mat: str = "metal_black",
        has_lock: bool = False,
    ) -> Dict[str, Any]:
        """Build a pivoted multi-material door node whose origin lies exactly on the physical hinge axis."""
        is_left = hinge_side.upper() == "L"
        hinge_x = center_x - door_w * 0.5 if is_left else center_x + door_w * 0.5
        local_cx = door_w * 0.5 if is_left else -door_w * 0.5
        open_angle = -1.64 if is_left else 1.64

        part = self._new_part(
            name=f"DESPACE_DOOR_HINGE_{hinge_side.upper()}_{index_num}",
            pivot=(hinge_x, center_y, front_z),
            interactive={
                "despaceInteractive": True,
                "type": "hinge_door",
                "label": label,
                "axis": "y",
                "openValue": open_angle,
            },
        )

        # 1. Construct door leaf geometry according to photo-verified facade style
        if door_style == "glass_window":
            add_glass_framed_door(part, local_cx, door_w, door_h, door_t, frame_mat=door_mat, glass_mat="glass_clear")
        elif door_style == "mirror_framed":
            add_mirror_framed_door(part, local_cx, door_w, door_h, door_t, frame_mat=door_mat, mirror_mat="mirror_silver")
        elif door_style == "louver_open":
            add_open_louver_door(
                part,
                local_cx,
                door_w,
                door_h,
                door_t,
                n_slats=max(4, louver_slats or 9),
                frame_mat=door_mat,
                slat_mat="wood_primary_h",
                slat_fill_ratio=0.62,
            )
        elif door_style == "louver_two_tone":
            add_open_louver_door(
                part,
                local_cx,
                door_w,
                door_h,
                door_t,
                n_slats=max(4, louver_slats or 5),
                frame_mat="wood_primary",
                slat_mat="wood_secondary_h",
                slat_fill_ratio=0.68,
            )
        elif door_style == "vertical_slots":
            add_vent_slot_door(part, local_cx, door_w, door_h, door_t, n_slots=2, mat=door_mat)
        elif door_style == "grooved_4":
            add_grooved_door_panel(part, local_cx, door_w, door_h, door_t, sections=4, mat=door_mat)
        elif door_style == "x_brace_farmhouse":
            add_x_brace_farmhouse_door(part, local_cx, door_w, door_h, door_t, frame_mat="wood_accent", panel_mat="wood_dark_panel")
        elif door_style == "zest_quilted":
            add_zest_quilted_door(part, local_cx, door_w, door_h, door_t, frame_mat=door_mat, grid_cols=3, grid_rows=4 if door_h < 0.85 else 5)
        else:
            add_beveled_box(part, (local_cx, 0.0, 0.0), (door_w, door_h, door_t), bevel=0.0028, mat=door_mat)

        # 2. Concealed European soft-close cup hinges on rear inner edge (visible when door opens)
        hinge_y_off = min(door_h * 0.34, max(0.06, door_h * 0.5 - 0.08))
        add_cup_hinge(part, 0.0, hinge_y_off, -door_t * 0.5, is_left)
        add_cup_hinge(part, 0.0, -hinge_y_off, -door_t * 0.5, is_left)

        # 3. Front hardware
        self._attach_door_hardware(
            part,
            is_left=is_left,
            door_w=door_w,
            door_h=door_h,
            door_t=door_t,
            handle_style=handle_style,
            handle_orient=handle_orient,
            handle_pos=handle_pos,
            handle_mat=handle_mat,
            has_lock=has_lock,
        )
        return part

    def _add_sliding_drawer_part(
        self,
        index_num: int,
        label: str,
        center_x: float,
        center_y: float,
        front_z: float,
        drawer_w: float,
        drawer_h: float,
        cabinet_d: float,
        face_t: float = 0.017,
        drawer_mat: str = "wood_primary_h",
        tray_mat: str = "wood_interior",
        drawer_style: str = "smooth",
        handle_style: str = "bar_u",
        handle_count: int = 1,
        handle_mat: str = "metal_black",
        has_lock: bool = False,
    ) -> Dict[str, Any]:
        """Build a 5-sided hollow drawer tray + metallic side slides + beveled front faceplate & hardware."""
        slide_dist = round(min(0.28, cabinet_d * 0.56), 4)
        part = self._new_part(
            name=f"DESPACE_DRAWER_{index_num}",
            pivot=(center_x, center_y, front_z),
            interactive={
                "despaceInteractive": True,
                "type": "drawer",
                "label": label,
                "axis": "z",
                "openValue": slide_dist,
            },
        )

        # 1. Drawer faceplate
        if drawer_style == "zest_quilted":
            add_beveled_box(part, (0.0, 0.0, 0.0), (drawer_w, drawer_h, face_t), bevel=0.0024, mat="wood_primary")
            add_quilted_grid_panel(
                part,
                (0.0, 0.005, face_t * 0.5),
                drawer_w * 0.92,
                drawer_h * 0.72,
                cols=6,
                rows=2,
                mat="fabric_quilted",
                cushion_depth=0.006,
            )
            add_box(part, (0.0, -drawer_h * 0.44, face_t * 0.42), (drawer_w * 0.74, 0.008, 0.006), mat="shadow_dark")
        elif handle_style == "finger_bevel":
            add_beveled_box(part, (0.0, -0.003, 0.0), (drawer_w, drawer_h - 0.006, face_t), bevel=0.0030, mat=drawer_mat)
            add_box(part, (0.0, drawer_h * 0.5 - 0.003, -0.002), (drawer_w * 0.98, 0.006, face_t * 0.60), mat="shadow_dark")
        else:
            add_beveled_box(part, (0.0, 0.0, 0.0), (drawer_w, drawer_h, face_t), bevel=0.0028, mat=drawer_mat)

        # 2. Front hardware
        fz = face_t * 0.5
        if drawer_style != "zest_quilted" and handle_count > 0:
            if handle_style == "cup_pull":
                add_cup_pull(part, (0.0, 0.004, fz), width=min(0.084, drawer_w * 0.25), height=0.028, depth=0.016, mat=handle_mat)
            elif handle_style == "knob_round":
                if handle_count >= 2:
                    kx = min(0.22, drawer_w * 0.27)
                    add_round_knob(part, (-kx, 0.0, fz), radius=0.0135, depth=0.020, mat=handle_mat)
                    add_round_knob(part, (kx, 0.0, fz), radius=0.0135, depth=0.020, mat=handle_mat)
                else:
                    add_round_knob(part, (0.0, 0.0, fz), radius=0.0135, depth=0.020, mat=handle_mat)
            elif handle_style == "bow_arc":
                add_curved_bow_handle(part, (0.0, 0.0, fz), length=min(0.145, drawer_w * 0.29), orientation="h", mat=handle_mat, arch_depth=0.024, radius=0.0046)
            elif handle_style not in ("finger_bevel", "none"):
                add_bar_handle(part, (0.0, 0.0, fz), length=min(0.15, drawer_w * 0.34), orientation="h", mat=handle_mat)

        if has_lock:
            add_keyhole_lock(part, (0.0, drawer_h * 0.24, fz), radius=0.011, mat="metal_chrome")

        # 3. Inner 5-sided drawer tray + metallic side telescopic ball-bearing rails
        box_d = max(0.10, cabinet_d - 0.058)
        box_w = max(0.06, drawer_w * 0.90)
        box_h = max(0.04, drawer_h * 0.72)
        side_t = 0.011
        z_mid = -face_t * 0.5 - box_d * 0.5
        y_base = -drawer_h * 0.5 + 0.012
        add_box(part, (0.0, y_base + side_t * 0.5, z_mid), (box_w, side_t, box_d), mat=tray_mat)
        add_box(part, (-box_w * 0.5 + side_t * 0.5, y_base + box_h * 0.5, z_mid), (side_t, box_h, box_d), mat=tray_mat)
        add_box(part, (box_w * 0.5 - side_t * 0.5, y_base + box_h * 0.5, z_mid), (side_t, box_h, box_d), mat=tray_mat)
        add_box(part, (0.0, y_base + box_h * 0.5, -face_t * 0.5 - box_d + side_t * 0.5), (box_w - side_t * 2.0, box_h, side_t), mat=tray_mat)
        for sx in (-box_w * 0.5 - 0.003, box_w * 0.5 + 0.003):
            add_box(part, (sx, y_base + box_h * 0.45, z_mid), (0.005, 0.022, box_d * 0.92), mat="metal_chrome")
        return part

    def _add_sliding_barn_door_part(
        self,
        index_num: int,
        label: str,
        center_x: float,
        center_y: float,
        front_z: float,
        door_w: float,
        door_h: float,
        slide_dx: float,
        rail_local_y: float,
        door_t: float = 0.018,
        door_mat: str = "wood_accent",
        frame_mat: str = "wood_primary",
    ) -> Dict[str, Any]:
        """Build a photo-accurate Avenbury lateral sliding Barn Door with planked oak, iron track hangers & wheels."""
        part = self._new_part(
            name=f"DESPACE_DOOR_SLIDE_{index_num}",
            pivot=(center_x, center_y, front_z),
            interactive={
                "despaceInteractive": True,
                "type": "slide_door",
                "label": label,
                "axis": "x",
                "openValue": round(slide_dx, 4),
            },
        )
        stile_w = max(0.022, door_w * 0.062)
        inner_w = door_w - stile_w * 2.0
        n_planks = 3
        pw = (inner_w - 0.004 * (n_planks - 1)) / n_planks
        x_start = -inner_w * 0.5 + pw * 0.5

        add_box(part, (0.0, 0.0, -door_t * 0.18), (door_w * 0.98, door_h * 0.98, door_t * 0.50), mat=frame_mat)
        for i in range(n_planks):
            add_beveled_box(
                part,
                (x_start + i * (pw + 0.004), 0.0, door_t * 0.08),
                (pw, door_h * 0.98, door_t * 0.80),
                bevel=0.0024,
                mat=door_mat,
                uv_offset=((i * 0.37) % 1.0, 0.0),
            )
        add_beveled_box(part, (-door_w * 0.5 + stile_w * 0.5, 0.0, 0.002), (stile_w, door_h, door_t), bevel=0.002, mat=frame_mat)
        add_beveled_box(part, (door_w * 0.5 - stile_w * 0.5, 0.0, 0.002), (stile_w, door_h, door_t), bevel=0.002, mat=frame_mat)
        add_beveled_box(part, (0.0, door_h * 0.5 - 0.011, 0.002), (inner_w, 0.022, door_t), bevel=0.002, mat=frame_mat)
        add_beveled_box(part, (0.0, -door_h * 0.5 + 0.011, 0.002), (inner_w, 0.022, door_t), bevel=0.002, mat=frame_mat)

        add_bar_handle(part, (-door_w * 0.41, 0.0, door_t * 0.5), length=min(0.16, door_h * 0.24), orientation="v", mat="metal_black", standoff=0.022, thickness=0.009)
        add_barn_door_hangers(part, door_w, door_h, door_t, rail_local_y, mat="metal_black")
        return part

    def _build_door_pair_or_row(
        self,
        parts: List[Dict[str, Any]],
        carcass: Dict[str, Any],
        w: float,
        d: float,
        bay_bottom: float,
        bay_h: float,
        door_count: int,
        spec: Dict[str, Any],
        side_t: float = 0.018,
        door_t: float = 0.016,
    ):
        """Populate interior shelves/partitions and attach 2/3/4 individually hinged doors."""
        usable_w = w * 0.985 - side_t * 2.0
        usable_d = max(0.06, d - 0.055)
        shelf_zc = -0.020
        front_z = d * 0.5 - door_t * 0.5
        gap = 0.005

        door_style = spec.get("door_style", "smooth")
        door_mat = spec.get("door_mat", "wood_primary")
        open_center_niche = bool(spec.get("open_center_niche", False))
        louver_slats = int(spec.get("louver_slats") or (8 if bay_h >= 0.72 else 6))
        shelf_count = int(spec.get("shelf_count") or (6 if bay_h >= 1.25 else 4))
        handle_style = spec.get("handle_style", "bar_u")
        handle_orient = spec.get("handle_orient", "v")
        handle_pos = spec.get("handle_pos", "mid_center_pair")
        handle_mat = spec.get("handle_mat", "metal_black")

        is_2x2 = door_count == 4 and w < 1.30
        cols = 2 if is_2x2 else door_count
        rows = 2 if is_2x2 else 1

        if cols == 3:
            div_x = usable_w / 6.0
            add_box(carcass, (div_x, bay_bottom + bay_h * 0.5, shelf_zc), (side_t * 0.88, bay_h - side_t * 0.5, usable_d), mat="wood_interior")
        elif cols == 4:
            for frac in (-0.25, 0.0, 0.25):
                add_box(carcass, (usable_w * frac, bay_bottom + bay_h * 0.5, shelf_zc), (side_t * 0.82, bay_h - side_t * 0.5, usable_d), mat="wood_interior")

        n_shelves = max(2, shelf_count)
        door_w = (w * 0.955 - gap * (cols - 1)) / cols
        start_x = -((door_w * cols + gap * (cols - 1)) * 0.5) + door_w * 0.5

        if is_2x2 and open_center_niche:
            niche_h = max(0.15, min(0.24, bay_h * 0.135))
            rem_h = bay_h - side_t - niche_h
            upper_h = rem_h * 0.50
            lower_h = rem_h * 0.50
            lower_bot = bay_bottom
            upper_bot = bay_bottom + lower_h + niche_h

            add_beveled_box(carcass, (0.0, upper_bot, -0.005), (usable_w + 0.002, 0.020, d * 0.95), bevel=0.002, mat="wood_primary_h")
            add_beveled_box(carcass, (0.0, lower_bot + lower_h, -0.005), (usable_w + 0.002, 0.020, d * 0.95), bevel=0.002, mat="wood_primary_h")

            upper_shelves = max(2, n_shelves // 2)
            lower_shelves = max(2, n_shelves - upper_shelves)
            for s in range(1, upper_shelves):
                sy = upper_bot + s * (upper_h / upper_shelves)
                add_beveled_box(carcass, (0.0, sy, shelf_zc), (usable_w, 0.016, usable_d), bevel=0.0015, mat="wood_interior")
            for s in range(1, lower_shelves):
                sy = lower_bot + s * (lower_h / lower_shelves)
                add_beveled_box(carcass, (0.0, sy, shelf_zc), (usable_w, 0.016, usable_d), bevel=0.0015, mat="wood_interior")

            row_specs = [
                (" trên", upper_bot + upper_h * 0.5, upper_h * 0.96),
                (" dưới", lower_bot + lower_h * 0.5, lower_h * 0.96),
            ]
        else:
            for s in range(1, n_shelves):
                sy = bay_bottom + s * (bay_h / n_shelves)
                add_beveled_box(carcass, (0.0, sy, shelf_zc), (usable_w, 0.016, usable_d), bevel=0.0015, mat="wood_interior")
            row_h = (bay_h - side_t - gap * (rows - 1)) / rows
            row_specs = []
            for r in range(rows):
                tier_vi = (" trên" if r == 0 else " dưới") if rows > 1 else ""
                row_cy = bay_bottom + bay_h - side_t * 0.5 - r * (row_h + gap) - row_h * 0.5
                row_specs.append((tier_vi, row_cy, row_h * 0.96))

        door_idx = 1
        for tier_vi, row_cy, door_h in row_specs:
            for c in range(cols):
                dx = start_x + c * (door_w + gap)
                if cols == 3:
                    hinge_side = "L" if c == 0 else "R"
                else:
                    hinge_side = "R" if (c % 2 == 1) else "L"
                side_vi = "trái" if hinge_side == "L" else "phải"
                label = f"Cánh{tier_vi} {door_idx} ({side_vi})"

                if door_style == "zest_mirror_combo":
                    eff_style = "zest_quilted" if c == 0 else "mirror_framed"
                else:
                    eff_style = door_style

                parts.append(
                    self._add_hinged_door_part(
                        door_idx,
                        label,
                        hinge_side,
                        dx,
                        row_cy,
                        front_z,
                        door_w,
                        door_h,
                        door_t=door_t,
                        door_style=eff_style,
                        door_mat=door_mat,
                        louver_slats=louver_slats if eff_style in ("louver_open", "louver_two_tone") else 0,
                        handle_style=handle_style,
                        handle_orient=handle_orient,
                        handle_pos=handle_pos,
                        handle_mat=handle_mat,
                    )
                )
                door_idx += 1

    # -------------------------------------------------------------------------
    # 1. Articulated Shoe Cabinet
    # -------------------------------------------------------------------------
    def _build_shoe_cabinet_parts(self, w: float, d: float, h: float, spec: Dict[str, Any]) -> List[Dict[str, Any]]:
        carcass = self._new_part("Carcass")
        parts: List[Dict[str, Any]] = [carcass]

        leg_style = spec.get("leg_style", "splayed_square")
        leg_h = self._resolve_leg_height(h, spec, default_ratio=0.11)
        leg_mat = spec.get("leg_mat", "metal_black")
        thick_top = bool(spec.get("thick_top", False))
        top_t = 0.028 if thick_top else 0.022
        side_t = 0.018
        body_h = h - leg_h - top_t

        self._add_hollow_carcass(
            carcass,
            w,
            d,
            leg_h,
            body_h,
            top_t=top_t,
            side_t=side_t,
            top_mat=spec.get("top_mat", "wood_primary_h"),
            side_mat=spec.get("side_mat", "wood_primary"),
            thick_top=thick_top,
        )
        self._add_base_and_legs(
            carcass,
            w,
            d,
            leg_h,
            leg_style=leg_style,
            side_t=side_t,
            leg_mat=leg_mat,
            center_legs=int(spec.get("center_legs", 0) or 0),
        )

        drawer_count = int(spec.get("drawer_count", 0) or 0)
        external_drawer = bool(spec.get("external_drawer", False))
        door_count = max(2, int(spec.get("door_count", 3 if w >= 0.95 else 2)))
        door_bay_h = body_h

        if drawer_count > 0 and external_drawer:
            drawer_bay_h = min(0.18, body_h * 0.19)
            door_bay_h = body_h - drawer_bay_h
            sep_y = leg_h + door_bay_h
            add_beveled_box(carcass, (0.0, sep_y, -0.010), (w * 0.95 - side_t, 0.018, max(0.08, d - 0.025)), bevel=0.0018, mat="wood_primary_h")
            gap = 0.007
            dw = (w * 0.935 - gap * (drawer_count - 1)) / drawer_count
            dh = drawer_bay_h * 0.84
            start_dx = -((dw * drawer_count + gap * (drawer_count - 1)) * 0.5) + dw * 0.5
            dy = sep_y + drawer_bay_h * 0.49
            d_style = spec.get("drawer_style", "smooth")
            for i in range(drawer_count):
                parts.append(
                    self._add_sliding_drawer_part(
                        i + 1,
                        f"Ngăn kéo {i + 1}",
                        start_dx + i * (dw + gap),
                        dy,
                        d * 0.5 - 0.009,
                        dw,
                        dh,
                        d,
                        drawer_mat=spec.get("drawer_mat", "wood_primary_h"),
                        drawer_style=d_style,
                        handle_style="none" if d_style == "zest_quilted" else "bar_u",
                        handle_count=0 if d_style == "zest_quilted" else 1,
                        handle_mat=spec.get("handle_mat", "metal_black"),
                    )
                )
        elif drawer_count > 0:
            inner_w = max(0.18, w * 0.44 - side_t)
            inner_h = min(0.11, body_h * 0.16)
            parts.append(
                self._add_sliding_drawer_part(
                    1,
                    "Ngăn kéo ẩn trên",
                    0.0,
                    leg_h + body_h - inner_h * 0.72,
                    d * 0.5 - 0.034,
                    inner_w,
                    inner_h,
                    d * 0.86,
                    handle_style="bar_u",
                    handle_mat="metal_chrome",
                )
            )

        self._build_door_pair_or_row(
            parts,
            carcass,
            w,
            d,
            leg_h + side_t,
            door_bay_h - side_t,
            door_count,
            spec,
            side_t=side_t,
        )
        return parts

    # -------------------------------------------------------------------------
    # 2. Articulated Wardrobe / Tall Storage Tower
    # -------------------------------------------------------------------------
    def _build_wardrobe_parts(self, w: float, d: float, h: float, spec: Dict[str, Any]) -> List[Dict[str, Any]]:
        carcass = self._new_part("Carcass")
        parts: List[Dict[str, Any]] = [carcass]

        leg_style = spec.get("leg_style", "plinth")
        plinth_h = self._resolve_leg_height(h, spec, default_ratio=0.036)
        leg_mat = spec.get("leg_mat", "wood_primary")
        crown_h = 0.024
        side_t = 0.019
        body_h = h - plinth_h - crown_h

        self._add_base_and_legs(carcass, w, d, plinth_h, leg_style=leg_style, side_t=side_t, leg_mat=leg_mat)
        self._add_hollow_carcass(carcass, w, d, plinth_h, body_h, top_t=crown_h, side_t=side_t)

        usable_w = w * 0.985 - side_t * 2.0
        usable_d = max(0.10, d - 0.058)
        shelf_zc = -0.020

        door_count = max(2, int(spec.get("door_count", 3 if w >= 1.08 else 2)))
        door_style = spec.get("door_style", "smooth")
        door_mat = spec.get("door_mat", "wood_primary")
        open_center_niche = bool(spec.get("open_center_niche", False))
        drawer_count = int(spec.get("drawer_count", 0) or 0)
        handle_style = spec.get("handle_style", "wood_block")
        handle_orient = spec.get("handle_orient", "v")
        handle_pos = spec.get("handle_pos", "mid_center_pair")
        handle_mat = spec.get("handle_mat", "wood_secondary")
        has_lock = bool(spec.get("has_lock", False))
        wardrobe_mode = spec.get("wardrobe_mode", "")

        # 4-door tall tower with open center display niche (Tower 019/020)
        if door_count == 4 and open_center_niche:
            self._build_door_pair_or_row(
                parts,
                carcass,
                w,
                d,
                plinth_h + side_t,
                body_h - side_t,
                door_count,
                spec,
                side_t=side_t,
                door_t=0.016,
            )
            return parts

        # Interior layout matching actual product photography
        if wardrobe_mode == "multi_shelf_tall":
            # Skyline 3-Door Tall Multipurpose (018): left 2-door bay + right 1-door bay filled with shelves!
            div_x = usable_w / 6.0
            add_box(carcass, (div_x, plinth_h + body_h * 0.5, shelf_zc), (0.018, body_h - side_t * 0.5, usable_d), mat="wood_interior")
            n_sh = int(spec.get("shelf_count") or 8)
            for s in range(1, n_sh):
                sy = plinth_h + side_t + s * ((body_h - side_t) / n_sh)
                add_beveled_box(carcass, (0.0, sy, shelf_zc), (usable_w, 0.016, usable_d), bevel=0.0015, mat="wood_interior")
        elif (door_count == 2 and drawer_count > 0) or wardrobe_mode == "vault_hidden_drawer":
            # Vault (023): upper brushed-chrome hanging rail, mid full-width hidden locking drawer, 2 lower shelves
            rail_y = plinth_h + body_h * 0.91
            mid_top_y = plinth_h + body_h * 0.52
            low_shelf_y = plinth_h + body_h * 0.24
            drawer_h = body_h * 0.12
            drawer_cy = mid_top_y - drawer_h * 0.5 - 0.012
            add_cylinder(carcass, (-usable_w * 0.48, rail_y, 0.0), (usable_w * 0.48, rail_y, 0.0), 0.012, 0.012, segments=14, mat="metal_chrome")
            for sx in (-usable_w * 0.48, usable_w * 0.48):
                add_cylinder(carcass, (sx, rail_y, 0.0), (sx + (0.012 if sx < 0 else -0.012), rail_y, 0.0), 0.020, 0.016, segments=12, mat="metal_chrome")
            add_beveled_box(carcass, (0.0, mid_top_y, shelf_zc), (usable_w, 0.018, usable_d), bevel=0.0015, mat="wood_interior")
            add_beveled_box(carcass, (0.0, low_shelf_y, shelf_zc), (usable_w, 0.018, usable_d), bevel=0.0015, mat="wood_interior")
            parts.append(
                self._add_sliding_drawer_part(
                    1,
                    "Ngăn kéo ẩn bảo mật",
                    0.0,
                    drawer_cy,
                    d * 0.5 - 0.036,
                    usable_w * 0.94,
                    drawer_h,
                    d * 0.84,
                    drawer_mat="wood_primary_h",
                    tray_mat="white_matte",
                    handle_style="finger_bevel",
                    handle_count=0,
                    has_lock=True,
                )
            )
        elif wardrobe_mode == "hang_top_shelves_bottom":
            # Nexa 2-Door (022/024): full-width upper chrome clothes rod + 3 full-width lower shelves
            rail_y = plinth_h + body_h * 0.90
            add_cylinder(carcass, (-usable_w * 0.48, rail_y, 0.0), (usable_w * 0.48, rail_y, 0.0), 0.012, 0.012, segments=14, mat="metal_chrome")
            for frac in (0.48, 0.30, 0.14):
                add_beveled_box(carcass, (0.0, plinth_h + body_h * frac, shelf_zc), (usable_w, 0.017, usable_d), bevel=0.0015, mat="wood_interior")
        else:
            # Wardura 3-Door (021): Left 2-door bay hanging rod + 2 lower shelves; Right 1-door bay 4 shelves
            part_x = usable_w / 6.0 if door_count == 3 else usable_w * 0.05
            add_box(carcass, (part_x, plinth_h + body_h * 0.5, shelf_zc), (0.018, body_h - side_t * 0.5, usable_d), mat="wood_interior")
            left_w = (part_x - (-usable_w * 0.5)) - 0.014
            left_cx = (-usable_w * 0.5 + part_x) * 0.5
            right_w = (usable_w * 0.5 - part_x) - 0.014
            right_cx = (part_x + usable_w * 0.5) * 0.5
            rail_y = plinth_h + body_h * 0.90
            add_cylinder(carcass, (left_cx - left_w * 0.46, rail_y, 0.0), (left_cx + left_w * 0.46, rail_y, 0.0), 0.012, 0.012, segments=14, mat="metal_chrome")
            for frac in (0.36, 0.18):
                add_beveled_box(carcass, (left_cx, plinth_h + body_h * frac, shelf_zc), (left_w, 0.017, usable_d), bevel=0.0015, mat="wood_interior")
            for frac in (0.76, 0.56, 0.36, 0.18):
                add_beveled_box(carcass, (right_cx, plinth_h + body_h * frac, shelf_zc), (right_w, 0.017, usable_d), bevel=0.0015, mat="wood_interior")
            if drawer_count > 0:
                parts.append(
                    self._add_sliding_drawer_part(
                        1,
                        "Ngăn kéo ẩn",
                        right_cx,
                        plinth_h + body_h * 0.10,
                        d * 0.5 - 0.036,
                        max(0.14, right_w * 0.92),
                        body_h * 0.10,
                        d * 0.84,
                        handle_style="bar_u",
                        handle_mat="metal_chrome",
                    )
                )

        # Full-height hinged doors
        gap = 0.005
        door_w = (w * 0.965 - gap * (door_count - 1)) / door_count
        door_h = body_h * 0.97
        start_x = -((door_w * door_count + gap * (door_count - 1)) * 0.5) + door_w * 0.5
        door_y = plinth_h + body_h * 0.5
        front_z = d * 0.5 - 0.008

        for i in range(door_count):
            dx = start_x + i * (door_w + gap)
            hinge_side = "L" if (door_count == 3 and i == 0) else ("R" if (door_count == 3) else ("R" if i % 2 == 1 else "L"))
            side_vi = "trái" if hinge_side == "L" else "phải"
            parts.append(
                self._add_hinged_door_part(
                    i + 1,
                    f"Cánh tủ áo {i + 1} ({side_vi})",
                    hinge_side,
                    dx,
                    door_y,
                    front_z,
                    door_w,
                    door_h,
                    door_t=0.017,
                    door_style=door_style,
                    door_mat=door_mat,
                    handle_style=handle_style,
                    handle_orient=handle_orient,
                    handle_pos=handle_pos,
                    handle_mat=handle_mat,
                    has_lock=(has_lock and i == 1),
                )
            )
        return parts

    # -------------------------------------------------------------------------
    # 3. Articulated Bookcase (Grace Ladder / Aura Asymmetric / Nova Stacked / Shelvo Glass / Open)
    # -------------------------------------------------------------------------
    def _build_bookcase_parts(self, w: float, d: float, h: float, spec: Dict[str, Any]) -> List[Dict[str, Any]]:
        carcass = self._new_part("Carcass")
        parts: List[Dict[str, Any]] = [carcass]

        mode = spec.get("bookcase_mode", "open_shelving")
        panel_t = 0.022
        shelf_count = int(spec.get("shelf_count") or (5 if h >= 1.35 else 4))

        # --- MODE A: Grace Corner Ladder A-Frame Bookshelf (AXG-STR-026) ---
        if mode == "ladder_a_frame":
            n_tiers = max(4, min(5, shelf_count))
            right_x = w * 0.5
            left_x = -w * 0.5

            # Flush vertical right back panel & flat floor base board on Y=0
            add_beveled_box(carcass, (right_x - panel_t * 0.5, h * 0.5, 0.0), (panel_t, h, d), bevel=0.0022, mat="wood_primary")
            add_beveled_box(carcass, (0.0, panel_t * 0.5, 0.0), (w, panel_t, d), bevel=0.0022, mat="wood_primary_h")

            # Continuous silky-smooth slanted diagonal hypotenuse beam (zero stair-stepping!)
            beam_t = 0.036
            apex_x = right_x - w * 0.16
            add_slanted_beam(
                carcass,
                (left_x + beam_t * 0.55, panel_t * 0.5),
                (apex_x, h - panel_t * 0.5),
                thickness=beam_t,
                z_center=0.0,
                depth_z=d,
                mat="wood_primary",
            )
            top_cap_w = right_x - apex_x
            add_beveled_box(carcass, (right_x - top_cap_w * 0.5, h - panel_t * 0.5, 0.0), (top_cap_w, panel_t, d), bevel=0.002, mat="wood_primary_h")

            # Cantilevered horizontal shelves stepping progressively narrower bottom -> top
            for s in range(1, n_tiers):
                frac = s / n_tiers
                sy = frac * (h - panel_t) + panel_t * 0.5
                diag_x = (left_x + beam_t * 0.55) + frac * (apex_x - (left_x + beam_t * 0.55))
                shelf_w = max(0.10, (right_x - panel_t) - diag_x + 0.012)
                shelf_cx = (right_x - panel_t) - shelf_w * 0.5
                add_beveled_box(carcass, (shelf_cx, sy, 0.0), (shelf_w, panel_t, d * 0.98), bevel=0.002, mat="wood_primary_h")
            return parts

        leg_style = spec.get("leg_style", "splayed_square")
        leg_h = self._resolve_leg_height(h, spec, default_ratio=0.065)
        leg_mat = spec.get("leg_mat", "metal_black")
        body_h = h - leg_h

        # --- MODE B: Aura Asymmetric Display Bookcase (AXG-STR-025) ---
        if mode == "aura_asymmetric":
            self._add_base_and_legs(carcass, w, d, leg_h, leg_style=leg_style, side_t=panel_t, leg_mat=leg_mat)
            lower_h = body_h * 0.34
            upper_h = body_h - lower_h
            split_y = leg_h + lower_h
            inner_w = w - panel_t * 2.0

            add_beveled_box(carcass, (-w * 0.5 + panel_t * 0.5, leg_h + body_h * 0.5, 0.0), (panel_t, body_h, d), bevel=0.0022, mat="wood_primary")
            add_beveled_box(carcass, (w * 0.5 - panel_t * 0.5, leg_h + body_h * 0.5, 0.0), (panel_t, body_h, d), bevel=0.0022, mat="wood_primary")
            add_beveled_box(carcass, (0.0, leg_h + panel_t * 0.5, -0.004), (inner_w + 0.004, panel_t, d - 0.008), bevel=0.002, mat="wood_primary_h")
            add_beveled_box(carcass, (0.0, split_y, 0.0), (inner_w + 0.004, panel_t, d), bevel=0.002, mat="wood_primary_h")
            add_beveled_box(carcass, (0.0, h - panel_t * 0.5, 0.0), (w, panel_t, d), bevel=0.0022, mat="wood_primary_h")

            # Lower enclosed cabinet back & interior shelf
            add_box(carcass, (0.0, leg_h + lower_h * 0.5, -d * 0.5 + 0.006), (inner_w, lower_h - panel_t, 0.012), mat="wood_interior")
            add_beveled_box(carcass, (0.0, leg_h + lower_h * 0.50, -0.016), (inner_w, 0.016, d - 0.036), bevel=0.0015, mat="wood_interior")

            # Upper iconic staggered open geometric shelves with selective back panels
            y_low_slot = split_y + upper_h * 0.16
            y_mid_tier = split_y + upper_h * 0.58
            add_beveled_box(carcass, (0.0, y_low_slot, 0.0), (inner_w, panel_t * 0.90, d), bevel=0.002, mat="wood_primary_h")
            add_beveled_box(carcass, (0.0, y_mid_tier, 0.0), (inner_w, panel_t * 0.90, d), bevel=0.002, mat="wood_primary_h")

            div_top_x = -inner_w * 0.12
            top_tier_h = (h - panel_t) - y_mid_tier
            top_tier_cy = (h - panel_t + y_mid_tier) * 0.5
            add_beveled_box(carcass, (div_top_x, top_tier_cy, 0.0), (panel_t * 0.85, top_tier_h, d * 0.98), bevel=0.0018, mat="wood_primary")
            tr_w = (inner_w * 0.5) - div_top_x
            add_box(carcass, ((div_top_x + inner_w * 0.5) * 0.5, top_tier_cy, -d * 0.5 + 0.006), (tr_w, top_tier_h, 0.012), mat="wood_primary")

            div_mid_x = inner_w * 0.12
            mid_tier_h = y_mid_tier - y_low_slot
            mid_tier_cy = (y_mid_tier + y_low_slot) * 0.5
            add_beveled_box(carcass, (div_mid_x, mid_tier_cy, 0.0), (panel_t * 0.85, mid_tier_h, d * 0.98), bevel=0.0018, mat="wood_primary")
            ml_w = div_mid_x - (-inner_w * 0.5)
            add_box(carcass, ((-inner_w * 0.5 + div_mid_x) * 0.5, mid_tier_cy, -d * 0.5 + 0.006), (ml_w, mid_tier_h, 0.012), mat="wood_primary")

            gap = 0.005
            dw = (inner_w - gap) * 0.5
            dh = lower_h - panel_t * 1.4
            for i in range(2):
                hinge_side = "L" if i == 0 else "R"
                dx = (-dw - gap) * 0.5 if i == 0 else (dw + gap) * 0.5
                parts.append(
                    self._add_hinged_door_part(
                        i + 1,
                        f"Cánh tủ dưới {i + 1}",
                        hinge_side,
                        dx,
                        leg_h + lower_h * 0.5,
                        d * 0.5 - 0.009,
                        dw,
                        dh,
                        door_t=0.016,
                        door_style="smooth",
                        door_mat="wood_primary",
                        handle_style="knob_round",
                        handle_pos="top_edge_pair",
                        handle_mat=spec.get("handle_mat", "metal_black"),
                    )
                )
            return parts

        # --- MODE C: Nova Tiered Lockable Cabinet (AXG-STR-027 / 028 / 029) ---
        if mode == "nova_stacked_doors":
            tiers = max(2, min(6, int(spec.get("tier_count") or shelf_count)))
            self._add_base_and_legs(carcass, w, d, leg_h, leg_style=leg_style, side_t=panel_t, leg_mat=leg_mat)
            self._add_hollow_carcass(carcass, w, d, leg_h, body_h - panel_t, top_t=panel_t, side_t=panel_t, thick_top=True)

            usable_w = w * 0.96 - panel_t * 2.0
            usable_d = max(0.08, d - 0.042)
            inner_h = body_h - panel_t * 2.0
            tier_h = inner_h / tiers
            gap_x = 0.005
            gap_y = 0.006
            dw = (usable_w - gap_x) * 0.5
            dh = tier_h - gap_y

            for t in range(1, tiers):
                sy = leg_h + panel_t + t * tier_h
                add_beveled_box(carcass, (0.0, sy, -0.014), (usable_w, 0.016, usable_d), bevel=0.0015, mat="wood_interior")

            door_idx = 1
            for t in range(tiers):
                tier_cy = (h - panel_t) - (t + 0.5) * tier_h
                for c in range(2):
                    hinge_side = "L" if c == 0 else "R"
                    dx = (-dw - gap_x) * 0.5 if c == 0 else (dw + gap_x) * 0.5
                    parts.append(
                        self._add_hinged_door_part(
                            door_idx,
                            f"Tầng {t + 1} - Cánh {'trái' if c == 0 else 'phải'}",
                            hinge_side,
                            dx,
                            tier_cy,
                            d * 0.5 - 0.009,
                            dw,
                            dh,
                            door_t=0.015,
                            door_style="smooth",
                            door_mat="wood_secondary",
                            handle_style="bar_u",
                            handle_orient="v",
                            handle_pos="mid_center_pair",
                            handle_mat="metal_black",
                            has_lock=(c == 1),
                        )
                    )
                    door_idx += 1
            return parts

        # --- MODE D: Shelvo Glass-Upper & Wood-Lower Bookcase (AXG-STR-030) ---
        if mode == "glass_upper_wood_lower":
            panel_t = 0.025  # 25mm European standard thick oak boards from product photo
            self._add_base_and_legs(carcass, w, d, leg_h, leg_style=leg_style, side_t=panel_t, leg_mat=leg_mat)
            self._add_hollow_carcass(carcass, w, d, leg_h, body_h - panel_t, top_t=panel_t, side_t=panel_t)

            usable_w = w * 0.985 - panel_t * 2.0
            usable_d = max(0.08, d - 0.048)
            inner_h = body_h - panel_t * 2.0
            lower_h = inner_h * 0.255
            upper_h = inner_h - lower_h
            split_y = leg_h + panel_t + lower_h

            add_beveled_box(carcass, (0.0, split_y, -0.012), (usable_w, panel_t * 0.90, usable_d + 0.008), bevel=0.002, mat="wood_primary_h")
            # Upper 3x2 symmetrical open display cubby grid (visible through clear glass!)
            add_beveled_box(carcass, (0.0, split_y + upper_h * 0.5, -0.016), (panel_t * 0.85, upper_h, usable_d), bevel=0.0018, mat="wood_primary")
            for k in (1, 2):
                sy = split_y + k * (upper_h / 3.0)
                add_beveled_box(carcass, (0.0, sy, -0.016), (usable_w, panel_t * 0.85, usable_d), bevel=0.0018, mat="wood_primary_h")
            add_beveled_box(carcass, (0.0, leg_h + panel_t + lower_h * 0.5, -0.020), (usable_w, 0.016, usable_d - 0.01), bevel=0.0015, mat="wood_interior")

            gap = 0.005
            dw = (usable_w - gap) * 0.5
            d_idx = 1
            for tier_cy, tier_h, style, h_pos in (
                (split_y + upper_h * 0.5, upper_h - 0.012, "glass_window", "bottom_center_pair"),
                (leg_h + panel_t + lower_h * 0.5, lower_h - 0.012, "smooth", "top_edge_pair"),
            ):
                for c in range(2):
                    hinge_side = "L" if c == 0 else "R"
                    dx = (-dw - gap) * 0.5 if c == 0 else (dw + gap) * 0.5
                    parts.append(
                        self._add_hinged_door_part(
                            d_idx,
                            f"Cánh {'kính trên' if style == 'glass_window' else 'gỗ dưới'} {c + 1}",
                            hinge_side,
                            dx,
                            tier_cy,
                            d * 0.5 - 0.009,
                            dw,
                            tier_h,
                            door_t=0.016,
                            door_style=style,
                            door_mat="wood_primary",
                            handle_style="knob_round",
                            handle_pos=h_pos,
                            handle_mat=spec.get("handle_mat", "metal_brass"),
                        )
                    )
                    d_idx += 1
            return parts

        # --- MODE E: Generic Open Shelving Bookcase ---
        self._add_base_and_legs(carcass, w, d, leg_h, leg_style=leg_style, side_t=panel_t, leg_mat=leg_mat)
        add_beveled_box(carcass, (-w * 0.5 + panel_t * 0.5, leg_h + body_h * 0.5, 0.0), (panel_t, body_h, d), bevel=0.0022, mat="wood_primary")
        add_beveled_box(carcass, (w * 0.5 - panel_t * 0.5, leg_h + body_h * 0.5, 0.0), (panel_t, body_h, d), bevel=0.0022, mat="wood_primary")
        add_box(carcass, (0.0, leg_h + body_h * 0.5, -d * 0.5 + 0.007), (w - panel_t * 2.0, body_h - panel_t, 0.012), mat="wood_interior")

        for s in range(shelf_count + 1):
            sy = leg_h + panel_t * 0.5 + s * ((body_h - panel_t) / max(1, shelf_count))
            add_beveled_box(carcass, (0.0, sy, 0.0), (w - panel_t * 0.2, panel_t, d), bevel=0.002, mat="wood_primary_h")
        for s in range(min(2, max(1, shelf_count - 1))):
            sy_low = leg_h + s * (body_h / max(1, shelf_count))
            tier_h = body_h / max(1, shelf_count)
            add_beveled_box(carcass, (0.0, sy_low + tier_h * 0.5, 0.0), (panel_t * 0.85, tier_h - panel_t, d * 0.96), bevel=0.0015, mat="wood_interior")

        door_count = int(spec.get("door_count", 0) or 0)
        if door_count > 0:
            gap = 0.005
            dw = (w - panel_t * 2.0 - gap * (door_count - 1)) / door_count
            dh = body_h * 0.95
            start_x = -((dw * door_count + gap * (door_count - 1)) * 0.5) + dw * 0.5
            for i in range(door_count):
                hinge_side = "L" if i % 2 == 0 else "R"
                parts.append(
                    self._add_hinged_door_part(
                        i + 1,
                        f"Cánh tủ sách {i + 1}",
                        hinge_side,
                        start_x + i * (dw + gap),
                        leg_h + body_h * 0.5,
                        d * 0.5 - 0.009,
                        dw,
                        dh,
                        door_t=0.015,
                        door_style=spec.get("door_style", "smooth"),
                    )
                )
        elif int(spec.get("drawer_count", 0) or 0) > 0:
            drawer_h = (body_h - panel_t) / max(1, shelf_count) - panel_t
            parts.append(
                self._add_sliding_drawer_part(
                    1,
                    "Ngăn kéo đáy",
                    0.0,
                    leg_h + panel_t + drawer_h * 0.5,
                    d * 0.5 - 0.009,
                    w - panel_t * 2.0 - 0.008,
                    drawer_h * 0.94,
                    d,
                )
            )
        return parts

    # -------------------------------------------------------------------------
    # 4. Articulated Multi-Drawer Dresser & Sliding Barn Door Sideboard
    # -------------------------------------------------------------------------
    def _build_chest_of_drawers_parts(self, w: float, d: float, h: float, spec: Dict[str, Any]) -> List[Dict[str, Any]]:
        carcass = self._new_part("Carcass")
        parts: List[Dict[str, Any]] = [carcass]

        leg_style = spec.get("leg_style", "corner_posts")
        leg_h = self._resolve_leg_height(h, spec, default_ratio=0.08)
        leg_mat = spec.get("leg_mat", "wood_primary")
        thick_top = bool(spec.get("thick_top", True))
        top_t = 0.028 if thick_top else 0.024
        side_t = 0.020
        body_h = h - leg_h - top_t

        self._add_hollow_carcass(carcass, w, d, leg_h, body_h, top_t=top_t, side_t=side_t, thick_top=thick_top)
        self._add_base_and_legs(carcass, w, d, leg_h, leg_style=leg_style, side_t=side_t, leg_mat=leg_mat)

        shell_w = w * (0.96 if thick_top else 0.985)
        usable_w = shell_w - side_t * 2.0
        usable_d = max(0.08, d - 0.050)
        shelf_zc = -0.020
        drawer_total = max(1, int(spec.get("drawer_count", 4)))
        has_barn = bool(spec.get("has_sliding_door", False))
        handle_style = spec.get("drawer_handle_style", "cup_pull" if has_barn else "knob_round")
        handle_count = int(spec.get("drawer_handle_count", 1 if has_barn else 2))
        handle_mat = spec.get("drawer_handle_mat", "metal_black")
        drawer_mat = spec.get("drawer_mat", "wood_primary_h")
        tray_mat = spec.get("drawer_tray_mat", "wood_interior")
        top_lock = bool(spec.get("top_drawer_lock", False))

        # Front corner frame stiles for authentic framed chest look (Avenbury 036, Iris 037/038, Regal 040)
        if leg_style in ("corner_posts", "arched_plinth"):
            stile_w = 0.024
            for sx in (-shell_w * 0.5 + stile_w * 0.5, shell_w * 0.5 - stile_w * 0.5):
                add_beveled_box(carcass, (sx, leg_h + body_h * 0.5, d * 0.5 - 0.011), (stile_w, body_h, 0.020), bevel=0.002, mat="wood_primary")
            usable_w -= stile_w * 0.9

        if has_barn:
            header_h = 0.048
            bay_h = body_h - header_h
            add_beveled_box(carcass, (0.0, leg_h + body_h - header_h * 0.5, d * 0.5 - 0.010), (shell_w - side_t * 0.5, header_h, 0.020), bevel=0.002, mat="wood_primary_h")
            rail_y = leg_h + body_h - header_h * 0.45
            add_barn_track_rail(carcass, shell_w, rail_y, d * 0.5, mat="metal_black")

            add_box(carcass, (0.0, leg_h + bay_h * 0.5, shelf_zc), (side_t, bay_h - side_t * 0.5, usable_d), mat="wood_interior")
            for s in (1, 2):
                sy = leg_h + s * (bay_h / 3.0)
                add_beveled_box(carcass, (usable_w * 0.25, sy, shelf_zc), (usable_w * 0.48, 0.016, usable_d), bevel=0.0015, mat="wood_interior")

            barn_w = usable_w * 0.515
            barn_h = bay_h * 0.955
            barn_cy = leg_h + bay_h * 0.50
            parts.append(
                self._add_sliding_barn_door_part(
                    1,
                    "Cánh lùa Barn Door",
                    usable_w * 0.255,
                    barn_cy,
                    d * 0.5 + 0.004,
                    barn_w,
                    barn_h,
                    slide_dx=-usable_w * 0.50,
                    rail_local_y=(rail_y - barn_cy),
                    door_mat=spec.get("barn_door_mat", "wood_accent"),
                    frame_mat="wood_primary",
                )
            )
            cols = 1
            rows = max(2, drawer_total)
            col_cx_list = [-usable_w * 0.25]
            col_w = usable_w * 0.47
            inner_bay_h = bay_h - side_t * 1.1
            top_drawer_edge_y = leg_h + bay_h - side_t * 0.4
        else:
            cols = 2 if (drawer_total >= 6 or (drawer_total % 2 == 0 and w >= 1.05)) else 1
            rows = max(1, (drawer_total + cols - 1) // cols)
            if cols == 2:
                add_box(carcass, (0.0, leg_h + body_h * 0.5, shelf_zc), (side_t, body_h - side_t, usable_d), mat="wood_interior")
                gap_c = 0.014
                col_w = (usable_w - gap_c) * 0.5
                col_cx_list = [-(col_w + gap_c) * 0.5, (col_w + gap_c) * 0.5]
            else:
                col_w = usable_w - 0.006
                col_cx_list = [0.0]
            inner_bay_h = body_h - side_t * 1.2
            top_drawer_edge_y = leg_h + body_h - side_t * 0.5

        gap_r = 0.008 if handle_style != "finger_bevel" else 0.010
        dh = (inner_bay_h - gap_r * (rows - 1)) / rows
        d_idx = 1
        for r in range(rows):
            cy = top_drawer_edge_y - r * (dh + gap_r) - dh * 0.5
            for cx in col_cx_list:
                if d_idx > drawer_total:
                    break
                parts.append(
                    self._add_sliding_drawer_part(
                        d_idx,
                        f"Ngăn kéo {d_idx}",
                        cx,
                        cy,
                        d * 0.5 - 0.008,
                        col_w,
                        dh,
                        d,
                        drawer_mat=drawer_mat,
                        tray_mat=tray_mat,
                        handle_style=handle_style,
                        handle_count=handle_count,
                        handle_mat=handle_mat,
                        has_lock=(top_lock and d_idx == 1),
                    )
                )
                d_idx += 1
        return parts

    # -------------------------------------------------------------------------
    # 5. Articulated Kitchen Cabinet / Utility Sideboard
    # -------------------------------------------------------------------------
    def _build_cabinet_parts(self, w: float, d: float, h: float, spec: Dict[str, Any], name: str = "") -> List[Dict[str, Any]]:
        carcass = self._new_part("Carcass")
        parts: List[Dict[str, Any]] = [carcass]

        leg_style = spec.get("leg_style", "low_block")
        plinth_h = self._resolve_leg_height(h, spec, default_ratio=0.05)
        leg_mat = spec.get("leg_mat", "metal_black")
        top_t = 0.024
        side_t = 0.018
        body_h = h - plinth_h - top_t

        self._add_hollow_carcass(
            carcass,
            w,
            d,
            plinth_h,
            body_h,
            top_t=top_t,
            side_t=side_t,
            top_mat=spec.get("top_mat", "wood_primary_h"),
            side_mat=spec.get("side_mat", "wood_primary"),
        )
        self._add_base_and_legs(carcass, w, d, plinth_h, leg_style=leg_style, side_t=side_t, leg_mat=leg_mat)

        door_count = max(2, int(spec.get("door_count", 3 if w >= 1.25 else 2)))
        self._build_door_pair_or_row(
            parts,
            carcass,
            w,
            d,
            plinth_h + side_t,
            body_h - side_t,
            door_count,
            spec,
            side_t=side_t,
        )
        return parts

    # -------------------------------------------------------------------------
    # 6. Upgraded Parametric Non-Cabinet Archetypes (Sofa, Table, Chair, Bed, Lamp)
    # -------------------------------------------------------------------------
    def _populate_sofa_part(self, part: Dict[str, Any], w: float, d: float, h: float):
        leg_h = max(0.08, h * 0.14)
        deck_h = h * 0.14
        cushion_h = h * 0.17
        arm_w = max(0.10, w * 0.10)
        arm_h = leg_h + deck_h + cushion_h + h * 0.15
        back_h = h - leg_h - deck_h

        add_beveled_box(part, (0.0, leg_h + deck_h * 0.5, 0.0), (w - arm_w * 1.6, deck_h, d * 0.92), bevel=0.008, mat="wood_primary")
        cush_n = 3 if w >= 1.95 else 2
        inner_w = w - arm_w * 2.0
        cw = (inner_w - 0.014 * (cush_n - 1)) / cush_n
        sx = -inner_w * 0.5 + cw * 0.5
        for i in range(cush_n):
            cx = sx + i * (cw + 0.014)
            add_beveled_box(part, (cx, leg_h + deck_h + cushion_h * 0.5, d * 0.04), (cw, cushion_h, d * 0.78), bevel=0.018, mat="wood_primary")
            add_beveled_box(part, (cx, leg_h + deck_h + cushion_h + back_h * 0.34, -d * 0.27), (cw * 0.97, back_h * 0.68, d * 0.20), bevel=0.020, mat="wood_primary")
        add_beveled_box(part, (0.0, leg_h + deck_h + back_h * 0.5, -d * 0.5 + d * 0.09), (w, back_h, d * 0.18), bevel=0.012, mat="wood_primary")
        add_beveled_box(part, (-w * 0.5 + arm_w * 0.5, leg_h + (arm_h - leg_h) * 0.5, 0.0), (arm_w, arm_h - leg_h, d * 0.94), bevel=0.014, mat="wood_primary")
        add_beveled_box(part, (w * 0.5 - arm_w * 0.5, leg_h + (arm_h - leg_h) * 0.5, 0.0), (arm_w, arm_h - leg_h, d * 0.94), bevel=0.014, mat="wood_primary")
        self._add_base_and_legs(part, w, d, leg_h, leg_style="splayed_round", leg_mat="metal_black")

    def _populate_table_part(self, part: Dict[str, Any], w: float, d: float, h: float):
        top_t = max(0.026, min(h * 0.07, 0.048))
        add_beveled_box(part, (0.0, h - top_t * 0.5, 0.0), (w, top_t, d), bevel=0.004, mat="wood_primary_h")
        leg_h = h - top_t
        apron_h = max(0.045, leg_h * 0.11)
        add_beveled_box(part, (0.0, h - top_t - apron_h * 0.5, d * 0.37), (w * 0.82, apron_h, 0.020), bevel=0.002, mat="wood_primary")
        add_beveled_box(part, (0.0, h - top_t - apron_h * 0.5, -d * 0.37), (w * 0.82, apron_h, 0.020), bevel=0.002, mat="wood_primary")
        add_beveled_box(part, (-w * 0.41, h - top_t - apron_h * 0.5, 0.0), (0.020, apron_h, d * 0.72), bevel=0.002, mat="wood_primary")
        add_beveled_box(part, (w * 0.41, h - top_t - apron_h * 0.5, 0.0), (0.020, apron_h, d * 0.72), bevel=0.002, mat="wood_primary")
        for sx in (-1.0, 1.0):
            for sz in (-1.0, 1.0):
                add_cylinder(part, (sx * (w * 0.43), 0.0, sz * (d * 0.39)), (sx * (w * 0.41), leg_h, sz * (d * 0.37)), 0.017, 0.026, segments=14, mat="wood_primary")

    def _populate_chair_part(self, part: Dict[str, Any], w: float, d: float, h: float):
        is_stool = h <= 0.55
        seat_h = h if is_stool else h * 0.48
        seat_t = max(0.05, h * 0.085)
        add_beveled_box(part, (0.0, seat_h - seat_t * 0.5, 0.0), (w * 0.96, seat_t, d * 0.92), bevel=0.012, mat="wood_primary")
        if not is_stool:
            back_h = h - seat_h
            for sx in (-w * 0.41, w * 0.41):
                add_cylinder(part, (sx, seat_h - seat_t, -d * 0.39), (sx, h - 0.04, -d * 0.44), 0.016, 0.014, segments=12, mat="wood_primary")
            add_beveled_box(part, (0.0, seat_h + back_h * 0.54, -d * 0.43), (w * 0.90, back_h * 0.72, 0.045), bevel=0.010, mat="wood_primary")
        leg_h = max(0.08, seat_h - seat_t)
        for sx in (-1.0, 1.0):
            for sz in (-1.0, 1.0):
                add_cylinder(part, (sx * w * 0.43, 0.0, sz * d * 0.41), (sx * w * 0.39, leg_h, sz * d * 0.37), 0.014, 0.020, segments=14, mat="metal_black")

    def _populate_bed_part(self, part: Dict[str, Any], w: float, d: float, h: float):
        leg_h = max(0.08, h * 0.09)
        frame_h = h * 0.19
        mattress_h = h * 0.25
        add_beveled_box(part, (0.0, h * 0.52, -d * 0.5 + 0.055), (w, h * 0.96, 0.10), bevel=0.012, mat="wood_primary")
        add_beveled_box(part, (0.0, leg_h + frame_h * 0.5, 0.03), (w * 0.98, frame_h, d * 0.94), bevel=0.008, mat="wood_primary")
        add_beveled_box(part, (0.0, leg_h + frame_h + mattress_h * 0.5, 0.05), (w * 0.92, mattress_h, d * 0.86), bevel=0.024, mat="white_matte")
        pw = w * 0.36
        add_beveled_box(part, (-w * 0.22, leg_h + frame_h + mattress_h + 0.055, -d * 0.28), (pw, 0.11, d * 0.18), bevel=0.025, mat="wood_secondary")
        add_beveled_box(part, (w * 0.22, leg_h + frame_h + mattress_h + 0.055, -d * 0.28), (pw, 0.11, d * 0.18), bevel=0.025, mat="wood_secondary")
        self._add_base_and_legs(part, w, d, leg_h, leg_style="splayed_round", leg_mat="metal_black")

    def _populate_lamp_part(self, part: Dict[str, Any], w: float, d: float, h: float):
        base_h = max(0.025, h * 0.04)
        base_r = min(w, d) * 0.36
        shade_h = h * 0.32
        shade_r_bot = min(w, d) * 0.48
        shade_r_top = shade_r_bot * 0.72
        stem_h = max(0.08, h - base_h - shade_h * 0.75)
        add_cylinder(part, (0.0, 0.0, 0.0), (0.0, base_h, 0.0), base_r, base_r * 0.92, segments=24, mat="metal_black")
        add_cylinder(part, (0.0, base_h, 0.0), (0.0, base_h + stem_h, 0.0), 0.014, 0.012, segments=16, mat="metal_brass")
        add_cylinder(part, (0.0, h - shade_h, 0.0), (0.0, h, 0.0), shade_r_bot, shade_r_top, segments=28, mat="white_matte", cap_start=False, cap_end=False)

    # Legacy single-mesh wrappers kept for backwards compatibility
    def _build_sofa_mesh(self, w: float, d: float, h: float):
        pt = self._new_part("Sofa")
        self._populate_sofa_part(pt, w, d, h)
        return self._flatten_parts([pt])

    def _build_table_mesh(self, w: float, d: float, h: float):
        pt = self._new_part("Table")
        self._populate_table_part(pt, w, d, h)
        return self._flatten_parts([pt])

    def _build_chair_mesh(self, w: float, d: float, h: float):
        pt = self._new_part("Chair")
        self._populate_chair_part(pt, w, d, h)
        return self._flatten_parts([pt])

    def _build_cabinet_mesh(self, w: float, d: float, h: float):
        return self._flatten_parts(self._build_cabinet_parts(w, d, h, {"door_count": 3 if w >= 1.25 else 2}))

    def _build_bed_mesh(self, w: float, d: float, h: float):
        pt = self._new_part("Bed")
        self._populate_bed_part(pt, w, d, h)
        return self._flatten_parts([pt])

    def _build_lamp_mesh(self, w: float, d: float, h: float):
        pt = self._new_part("Lamp")
        self._populate_lamp_part(pt, w, d, h)
        return self._flatten_parts([pt])
