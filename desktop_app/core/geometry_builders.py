"""
DeSpace 3D Studio — Parametric Furniture Geometry & Articulated Part Builders.

Constructs multi-part furniture architectures (carcasses, hinged doors,
sliding drawers, barn doors, and category-specific meshes) with UV atlas
coordinates and interactive articulation metadata.
"""

import re
from typing import Dict, Any, Tuple, List, Optional


class FurnitureGeometryMixin:
    """Mixin providing parametric procedural furniture meshes and articulated parts."""

    # -------------------------------------------------------------------------
    # 3D Architectural Geometry Generation (Articulated Parts + Interior Cavity)
    # -------------------------------------------------------------------------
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
            "interactive": interactive,
        }

    @staticmethod
    def _flatten_parts(parts: List[Dict[str, Any]]) -> Tuple[List[float], List[float], List[float], List[int]]:
        """Merge articulated parts into world-space geometry arrays for USDZ & rigid bounds."""
        all_p: List[float] = []
        all_n: List[float] = []
        all_uv: List[float] = []
        all_idx: List[int] = []
        for part in parts:
            px, py, pz = part["pivot"]
            p = part["positions"]
            v_offset = len(all_p) // 3
            for i in range(0, len(p), 3):
                all_p.extend((p[i] + px, p[i + 1] + py, p[i + 2] + pz))
            all_n.extend(part["normals"])
            all_uv.extend(part["uvs"])
            all_idx.extend(idx_val + v_offset for idx_val in part["indices"])
        return all_p, all_n, all_uv, all_idx

    @staticmethod
    def _parse_part_spec(name: str, w: float, d: float, h: float, arch: str, description: str = "") -> Dict[str, Any]:
        clean_name = re.sub(r"<[^>]+>", " ", name or "").lower()
        clean_desc = re.sub(r"<[^>]+>", " ", description or "").lower()
        combined = f"{clean_name} {clean_desc}"

        # Prefer explicit structured spec ("X Cánh cửa | Y Ngăn kệ | Z Ngăn kéo"), then fall back to title/prose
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
        # Strip explicit "0 ngăn kéo" phrasing before checking drawer presence keyword
        combined_no_zero_drawer = re.sub(r"\b0\s*(?:ngăn kéo|ngan keo|drawers?)\b", " ", combined)
        has_drawer_kw = any(k in combined_no_zero_drawer for k in ["ngăn kéo", "ngan keo", "hộc kéo", "drawer"])
        has_door_kw = any(k in clean_name for k in ["cánh", "canh", "cửa", "door", "tủ"])

        # Door front style from architectural cues using word boundaries (avoid matching 'slat' inside 'slate'!)
        if any(k in combined for k in ["farmhouse", "chữ x", "cross brace", "willowbrook"]):
            door_style = "x_brace"
        elif any(k in combined for k in ["cánh kính", "glass door", "shelvo"]):
            door_style = "glass"
        elif any(k in combined for k in ["gương soi", "tích hợp gương", "mirror"]):
            door_style = "mirror"
        elif (
            re.search(r"\b(?:louver(?:ed)?|slats?|slatted|nan|chớp)\b", combined)
            or any(k in combined for k in ["cánh chớp", "metro", "skyline", "ever fresh", "tower", "axis"])
        ):
            door_style = "louver"
        elif any(k in combined for k in ["zest", "ô vuông", "nổi ô"]):
            door_style = "framed"
        else:
            door_style = "smooth"

        # Archetype-specific structural resolution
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
                # Never fabricate phantom drawers onto open bookshelves or glass bookcases
                drawer_count = 1 if has_drawer_kw else 0
            if bookcase_mode != "ladder_a_frame":
                if door_count > 0 and door_style == "glass":
                    bookcase_mode = "glass_upper_wood_lower"
                elif door_count > 0 and h >= 1.25:
                    bookcase_mode = "hybrid_open_top_doors_bottom"
                else:
                    bookcase_mode = "open_shelving"
        elif arch == "wardrobe":
            if door_count is None:
                door_count = 4 if (w >= 1.18 and "4" in combined) else (3 if w >= 1.08 else 2)
            if drawer_count is None:
                drawer_count = 1 if has_drawer_kw else 0
        else:  # shoe_cabinet or cabinet / kitchen
            if door_count is None:
                if has_door_kw:
                    door_count = 4 if (h >= 1.20 and w >= 1.05 and "4" in combined) else (3 if w >= 0.95 else 2)
                else:
                    door_count = 2
            if drawer_count is None:
                # Default to 1 if title mentions drawer without count (never invent 2!)
                drawer_count = 1 if has_drawer_kw else 0

        # External visible drawer(s) for shoe cabinets unless explicitly marked as concealed/hidden
        has_hidden_drawer_kw = any(
            k in combined_no_zero_drawer
            for k in ["ngăn kéo ẩn", "ngan keo an", "hidden drawer", "bảo mật", "vault"]
        )
        external_drawer = (
            arch == "shoe_cabinet"
            and drawer_count > 0
            and not has_hidden_drawer_kw
        )
        open_center_niche = (
            arch in ("shoe_cabinet", "wardrobe", "cabinet")
            and door_count == 4
            and h >= 1.25
            and w < 1.30
        )

        return {
            "door_count": max(0, min(6, door_count or 0)),
            "drawer_count": max(0, min(8, drawer_count or 0)),
            "shelf_count": max(2, min(9, shelf_count)) if shelf_count else None,
            "has_sliding_door": has_sliding_door,
            "door_style": door_style,
            "bookcase_mode": bookcase_mode,
            "external_drawer": external_drawer,
            "open_center_niche": open_center_niche,
        }

    def _build_articulated_parts(
        self, category: str, name: str, width: float, depth: float, height: float, description: str = ""
    ) -> List[Dict[str, Any]]:
        """
        Build multi-part furniture hierarchy (static hollow Carcass + interior shelves/rail +
        individual pivoted Doors & sliding Drawers in local coordinates around their hinges/tracks).
        """
        arch = self._resolve_archetype(category, name, description)
        if arch in ("sofa", "chair", "table", "bed", "lamp"):
            p, n, uv, idx = self._build_geometry(f"{category} {name}", width, depth, height)
            part = self._new_part(name or arch)
            part["positions"], part["normals"], part["uvs"], part["indices"] = p, n, uv, idx
            return [part]

        spec = self._parse_part_spec(f"{category} {name}", width, depth, height, arch, description=description)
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
        """
        Generate parametric 3D vertices, normals, UVs and indices matching furniture archetype
        and exact real-world dimensions in meters (Y-up, Resting on Y=0 floor plane).
        """
        arch = self._resolve_archetype(category)
        if arch in ("shoe_cabinet", "wardrobe", "bookcase", "chest_of_drawers", "cabinet"):
            spec = self._parse_part_spec(category, width, depth, height, arch)
            if arch == "shoe_cabinet":
                parts = self._build_shoe_cabinet_parts(width, depth, height, spec)
            elif arch == "wardrobe":
                parts = self._build_wardrobe_parts(width, depth, height, spec)
            elif arch == "bookcase":
                parts = self._build_bookcase_parts(width, depth, height, spec)
            elif arch == "chest_of_drawers":
                parts = self._build_chest_of_drawers_parts(width, depth, height, spec)
            else:
                parts = self._build_cabinet_parts(width, depth, height, spec, category)
            return self._flatten_parts(parts)
        if arch == "sofa":
            return self._build_sofa_mesh(width, depth, height)
        if arch == "chair":
            return self._build_chair_mesh(width, depth, height)
        if arch == "table":
            return self._build_table_mesh(width, depth, height)
        if arch == "bed":
            return self._build_bed_mesh(width, depth, height)
        if arch == "lamp":
            return self._build_lamp_mesh(width, depth, height)
        return self._build_cabinet_mesh(width, depth, height)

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
        """Append an axis-aligned box with crisp per-face normals and UV mapping."""
        cx, cy, cz = center
        sx, sy, sz = size[0] / 2.0, size[1] / 2.0, size[2] / 2.0
        u0, v0, u1, v1 = uv_rect

        faces = [
            # Front (+Z)
            (
                [(cx - sx, cy - sy, cz + sz), (cx + sx, cy - sy, cz + sz), (cx + sx, cy + sy, cz + sz), (cx - sx, cy + sy, cz + sz)],
                (0.0, 0.0, 1.0),
            ),
            # Back (-Z)
            (
                [(cx + sx, cy - sy, cz - sz), (cx - sx, cy - sy, cz - sz), (cx - sx, cy + sy, cz - sz), (cx + sx, cy + sy, cz - sz)],
                (0.0, 0.0, -1.0),
            ),
            # Top (+Y)
            (
                [(cx - sx, cy + sy, cz + sz), (cx + sx, cy + sy, cz + sz), (cx + sx, cy + sy, cz - sz), (cx - sx, cy + sy, cz - sz)],
                (0.0, 1.0, 0.0),
            ),
            # Bottom (-Y)
            (
                [(cx - sx, cy - sy, cz - sz), (cx + sx, cy - sy, cz - sz), (cx + sx, cy - sy, cz + sz), (cx - sx, cy - sy, cz + sz)],
                (0.0, -1.0, 0.0),
            ),
            # Right (+X)
            (
                [(cx + sx, cy - sy, cz + sz), (cx + sx, cy - sy, cz - sz), (cx + sx, cy + sy, cz - sz), (cx + sx, cy + sy, cz + sz)],
                (1.0, 0.0, 0.0),
            ),
            # Left (-X)
            (
                [(cx - sx, cy - sy, cz - sz), (cx - sx, cy - sy, cz + sz), (cx - sx, cy + sy, cz + sz), (cx - sx, cy + sy, cz - sz)],
                (-1.0, 0.0, 0.0),
            ),
        ]

        # Note: in glTF, V=0 is top, V=1 is bottom, so bottom vertices get v1 and top vertices get v0
        face_uvs = [(u0, v1), (u1, v1), (u1, v0), (u0, v0)]

        for verts, norm in faces:
            start_idx = len(positions) // 3
            for i, v in enumerate(verts):
                positions.extend(v)
                normals.extend(norm)
                uvs.extend(face_uvs[i])

            indices.extend([
                start_idx, start_idx + 1, start_idx + 2,
                start_idx, start_idx + 2, start_idx + 3,
            ])

    # UV Presets referencing our synthesized 1024x1024 atlas
    UV_FRONT = (0.03, 0.03, 0.47, 0.47)
    UV_BACK = (0.53, 0.03, 0.97, 0.47)
    UV_SIDE = (0.03, 0.53, 0.47, 0.97)
    UV_TOP = (0.53, 0.53, 0.82, 0.82)
    UV_INTERIOR = (0.57, 0.87, 0.70, 0.98)
    UV_SLAT = (0.74, 0.87, 0.83, 0.98)
    UV_METAL = (0.88, 0.88, 0.98, 0.98)

    # -------------------------------------------------------------------------
    # Shared Hollow Carcass + Articulated Door / Drawer Builders
    # -------------------------------------------------------------------------
    def _add_hollow_carcass(
        self,
        carcass: Dict[str, Any],
        w: float,
        d: float,
        base_y: float,
        body_h: float,
        top_t: float = 0.024,
        side_t: float = 0.018,
        back_t: float = 0.012,
        recess_front: float = 0.018,
    ):
        """Construct a true hollow 5-sided outer cabinet shell so opened doors reveal interior depth."""
        p, n, uv, idx = carcass["positions"], carcass["normals"], carcass["uvs"], carcass["indices"]
        shell_w = w * 0.98
        shell_d = max(0.08, d - recess_front)
        shell_zc = -recess_front / 2.0

        # Bottom floor & overhanging top cap
        self._add_box(p, n, uv, idx, (0.0, base_y + side_t / 2.0, shell_zc), (shell_w, side_t, shell_d), self.UV_INTERIOR)
        self._add_box(p, n, uv, idx, (0.0, base_y + body_h + top_t / 2.0, 0.0), (w, top_t, d), self.UV_TOP)
        # Left & Right outer side panels
        self._add_box(p, n, uv, idx, (-shell_w / 2.0 + side_t / 2.0, base_y + body_h / 2.0, shell_zc), (side_t, body_h, shell_d), self.UV_SIDE)
        self._add_box(p, n, uv, idx, (shell_w / 2.0 - side_t / 2.0, base_y + body_h / 2.0, shell_zc), (side_t, body_h, shell_d), self.UV_SIDE)
        # Recessed back board
        inner_w = max(0.05, shell_w - side_t * 2.0)
        self._add_box(
            p, n, uv, idx,
            (0.0, base_y + body_h / 2.0, -d / 2.0 + back_t / 2.0),
            (inner_w, max(0.04, body_h - side_t), back_t),
            self.UV_BACK,
        )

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
        door_t: float = 0.015,
        louver_slats: int = 0,
        handle_tall: bool = False,
        door_style: str = "smooth",
    ) -> Dict[str, Any]:
        """
        Build a pivoted door node whose origin lies exactly on the physical hinge axis.
        Supports distinct facade treatments ('louver', 'x_brace', 'glass_window', 'framed', 'smooth').
        """
        is_left = hinge_side.upper() == "L"
        hinge_x = center_x - door_w / 2.0 if is_left else center_x + door_w / 2.0
        local_cx = door_w / 2.0 if is_left else -door_w / 2.0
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
        p, n, uv, idx = part["positions"], part["normals"], part["uvs"], part["indices"]

        if door_style == "glass_window":
            # Framed perimeter stiles/rails leaving clear display window to view shelves behind!
            rim_x = max(0.022, min(0.042, door_w * 0.14))
            rim_y = max(0.026, min(0.048, door_h * 0.07))
            self._add_box(p, n, uv, idx, (local_cx - door_w / 2.0 + rim_x / 2.0, 0.0, 0.0), (rim_x, door_h, door_t), self.UV_FRONT)
            self._add_box(p, n, uv, idx, (local_cx + door_w / 2.0 - rim_x / 2.0, 0.0, 0.0), (rim_x, door_h, door_t), self.UV_FRONT)
            self._add_box(p, n, uv, idx, (local_cx, door_h / 2.0 - rim_y / 2.0, 0.0), (max(0.02, door_w - rim_x * 2.0), rim_y, door_t), self.UV_FRONT)
            self._add_box(p, n, uv, idx, (local_cx, -door_h / 2.0 + rim_y / 2.0, 0.0), (max(0.02, door_w - rim_x * 2.0), rim_y, door_t), self.UV_FRONT)
        else:
            # Main solid door panel
            self._add_box(p, n, uv, idx, (local_cx, 0.0, 0.0), (door_w, door_h, door_t), self.UV_FRONT)

        # Louvered slats ONLY when door_style == 'louver'
        if door_style == "louver" and louver_slats > 0:
            for s in range(louver_slats):
                sy = -door_h * 0.36 + s * (door_h * 0.72 / max(1, louver_slats - 1))
                self._add_box(p, n, uv, idx, (local_cx, sy, door_t / 2.0 + 0.002), (door_w * 0.76, door_h * 0.042, 0.004), self.UV_SLAT)
        elif door_style == "x_brace":
            # Stepped diagonal farmhouse rails + raised border trim
            bt = max(0.016, door_w * 0.09)
            self._add_box(p, n, uv, idx, (local_cx - door_w / 2.0 + bt / 2.0, 0.0, door_t / 2.0 + 0.002), (bt, door_h * 0.96, 0.005), self.UV_TOP)
            self._add_box(p, n, uv, idx, (local_cx + door_w / 2.0 - bt / 2.0, 0.0, door_t / 2.0 + 0.002), (bt, door_h * 0.96, 0.005), self.UV_TOP)
            self._add_box(p, n, uv, idx, (local_cx, door_h * 0.44, door_t / 2.0 + 0.002), (door_w * 0.94, bt, 0.005), self.UV_TOP)
            self._add_box(p, n, uv, idx, (local_cx, -door_h * 0.44, door_t / 2.0 + 0.002), (door_w * 0.94, bt, 0.005), self.UV_TOP)
            steps = 7
            for k in range(steps):
                t = (k / (steps - 1)) - 0.5
                self._add_box(p, n, uv, idx, (local_cx + t * door_w * 0.62, t * door_h * 0.74, door_t / 2.0 + 0.003), (door_w * 0.16, door_h * 0.14, 0.004), self.UV_TOP)
                self._add_box(p, n, uv, idx, (local_cx - t * door_w * 0.62, t * door_h * 0.74, door_t / 2.0 + 0.003), (door_w * 0.16, door_h * 0.14, 0.004), self.UV_TOP)
        elif door_style == "framed":
            bt = max(0.014, door_w * 0.07)
            self._add_box(p, n, uv, idx, (local_cx - door_w / 2.0 + bt / 2.0, 0.0, door_t / 2.0 + 0.002), (bt, door_h * 0.94, 0.004), self.UV_SIDE)
            self._add_box(p, n, uv, idx, (local_cx + door_w / 2.0 - bt / 2.0, 0.0, door_t / 2.0 + 0.002), (bt, door_h * 0.94, 0.004), self.UV_SIDE)

        # Metallic pull handle near the swing edge (away from hinge)
        hx = door_w * 0.84 if is_left else -door_w * 0.84
        handle_h = min(0.30, door_h * 0.24) if handle_tall else min(0.14, door_h * 0.28)
        self._add_box(p, n, uv, idx, (hx, 0.0, door_t / 2.0 + 0.010), (0.012, handle_h, 0.015), self.UV_METAL)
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
        face_t: float = 0.015,
    ) -> Dict[str, Any]:
        """Build a 5-sided hollow drawer tray + front faceplate + metallic handle sliding along +Z."""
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
        p, n, uv, idx = part["positions"], part["normals"], part["uvs"], part["indices"]

        # Front faceplate & metallic bar handle
        self._add_box(p, n, uv, idx, (0.0, 0.0, 0.0), (drawer_w, drawer_h, face_t), self.UV_FRONT)
        self._add_box(p, n, uv, idx, (0.0, 0.0, face_t / 2.0 + 0.010), (min(0.16, drawer_w * 0.34), 0.012, 0.015), self.UV_METAL)

        # Inner drawer box extending backward (-Z from face)
        box_d = max(0.10, cabinet_d - 0.055)
        box_w = max(0.06, drawer_w * 0.90)
        box_h = max(0.04, drawer_h * 0.72)
        side_t = 0.010
        z_mid = -face_t / 2.0 - box_d / 2.0
        y_base = -drawer_h / 2.0 + 0.012
        # Drawer bottom
        self._add_box(p, n, uv, idx, (0.0, y_base + side_t / 2.0, z_mid), (box_w, side_t, box_d), self.UV_INTERIOR)
        # Left, Right & Back tray walls
        self._add_box(p, n, uv, idx, (-box_w / 2.0 + side_t / 2.0, y_base + box_h / 2.0, z_mid), (side_t, box_h, box_d), self.UV_INTERIOR)
        self._add_box(p, n, uv, idx, (box_w / 2.0 - side_t / 2.0, y_base + box_h / 2.0, z_mid), (side_t, box_h, box_d), self.UV_INTERIOR)
        self._add_box(p, n, uv, idx, (0.0, y_base + box_h / 2.0, -face_t / 2.0 - box_d + side_t / 2.0), (box_w - side_t * 2.0, box_h, side_t), self.UV_INTERIOR)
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
        door_t: float = 0.016,
    ) -> Dict[str, Any]:
        """Build a lateral sliding Barn Door node gliding horizontally along +/-X."""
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
        p, n, uv, idx = part["positions"], part["normals"], part["uvs"], part["indices"]
        self._add_box(p, n, uv, idx, (0.0, 0.0, 0.0), (door_w, door_h, door_t), self.UV_FRONT)
        # Signature X-brace / vertical battens & dark track handle
        self._add_box(p, n, uv, idx, (-door_w * 0.42, 0.0, door_t / 2.0 + 0.002), (0.028, door_h * 0.96, 0.004), self.UV_SLAT)
        self._add_box(p, n, uv, idx, (door_w * 0.42, 0.0, door_t / 2.0 + 0.002), (0.028, door_h * 0.96, 0.004), self.UV_SLAT)
        self._add_box(p, n, uv, idx, (0.0, 0.0, door_t / 2.0 + 0.011), (0.014, min(0.18, door_h * 0.28), 0.016), self.UV_METAL)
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
        side_t: float = 0.018,
        door_t: float = 0.015,
        louver_slats: int = 0,
        handle_tall: bool = False,
        shelf_count: int = 4,
        door_style: str = "smooth",
        open_center_niche: bool = False,
    ):
        """Populate interior shelves/partitions and attach 2/3/4 individually hinged doors."""
        cp, cn, cuv, cidx = carcass["positions"], carcass["normals"], carcass["uvs"], carcass["indices"]
        usable_w = w * 0.98 - side_t * 2.0
        usable_d = max(0.06, d - 0.055)
        shelf_zc = -0.022
        front_z = d / 2.0 - door_t / 2.0
        gap = 0.006

        # 2x2 Stacked 4 doors for tall/kitchen 4-door cabinets
        is_2x2 = (door_count == 4 and w < 1.30)
        cols = 2 if is_2x2 else door_count
        rows = 2 if is_2x2 else 1

        # Vertical compartment divider(s) inside hollow body
        if cols >= 2:
            div_x = 0.0 if cols == 2 else (-usable_w / 2.0 + usable_w / 3.0)
            self._add_box(cp, cn, cuv, cidx, (div_x, bay_bottom + bay_h / 2.0, shelf_zc), (side_t * 0.85, bay_h - side_t, usable_d), self.UV_INTERIOR)
        if cols == 4:
            for frac in (-0.25, 0.0, 0.25):
                self._add_box(cp, cn, cuv, cidx, (usable_w * frac, bay_bottom + bay_h / 2.0, shelf_zc), (side_t * 0.8, bay_h - side_t, usable_d), self.UV_INTERIOR)

        # Interior horizontal shelves inside cavity
        n_shelves = max(2, shelf_count)
        for s in range(1, n_shelves):
            sy = bay_bottom + s * (bay_h / n_shelves)
            self._add_box(cp, cn, cuv, cidx, (0.0, sy, shelf_zc), (usable_w, 0.016, usable_d), self.UV_INTERIOR)

        # Hinged doors arranged cleanly by row & col (supporting open center display cubby when 2x2 tall cabinet)
        door_w = (w * 0.94 - gap * (cols - 1)) / cols
        start_x = -((door_w * cols + gap * (cols - 1)) / 2.0) + door_w / 2.0

        if is_2x2 and open_center_niche:
            niche_h = max(0.14, min(0.24, bay_h * 0.14))
            rem_h = bay_h - side_t - niche_h
            upper_h = rem_h * 0.48
            lower_h = rem_h * 0.52
            upper_bot = bay_bottom + lower_h + niche_h
            lower_bot = bay_bottom
            # Clean open shelf frames capping center niche
            self._add_box(cp, cn, cuv, cidx, (0.0, upper_bot, -0.008), (usable_w, 0.018, d * 0.92), self.UV_TOP)
            self._add_box(cp, cn, cuv, cidx, (0.0, lower_bot + lower_h, -0.008), (usable_w, 0.018, d * 0.92), self.UV_TOP)
            row_specs = [
                (" trên", upper_bot + upper_h / 2.0, upper_h * 0.95),
                (" dưới", lower_bot + lower_h / 2.0, lower_h * 0.95),
            ]
        else:
            row_h = (bay_h - side_t - gap * (rows - 1)) / rows
            row_specs = []
            for r in range(rows):
                tier_vi = (" trên" if r == 0 else " dưới") if rows > 1 else ""
                row_cy = bay_bottom + bay_h - side_t / 2.0 - r * (row_h + gap) - row_h / 2.0
                row_specs.append((tier_vi, row_cy, row_h * 0.96))

        door_idx = 1
        for tier_vi, row_cy, door_h in row_specs:
            for c in range(cols):
                dx = start_x + c * (door_w + gap)
                hinge_side = "R" if ((cols == 3 and c == 2) or (cols != 3 and c % 2 == 1)) else "L"
                side_vi = "trái" if hinge_side == "L" else "phải"
                label = f"Cánh{tier_vi} {door_idx} ({side_vi})"
                eff_style = "x_brace" if (door_style == "x_brace" and c == 0) else ("smooth" if door_style == "x_brace" else door_style)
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
                        louver_slats=louver_slats if eff_style == "louver" else 0,
                        handle_tall=handle_tall,
                        door_style=eff_style,
                    )
                )
                door_idx += 1

    # 1. Articulated Shoe Cabinet (Hollow + Shelves + Doors + External/Internal Top Drawers)
    def _build_shoe_cabinet_parts(self, w: float, d: float, h: float, spec: Dict[str, Any]) -> List[Dict[str, Any]]:
        carcass = self._new_part("Carcass")
        parts: List[Dict[str, Any]] = [carcass]
        cp, cn, cuv, cidx = carcass["positions"], carcass["normals"], carcass["uvs"], carcass["indices"]

        leg_h = max(0.06, min(0.11, h * 0.12))
        top_t = 0.024
        side_t = 0.018
        body_h = h - leg_h - top_t

        self._add_hollow_carcass(carcass, w, d, leg_h, body_h, top_t=top_t, side_t=side_t)

        # Support legs
        leg_w = min(0.042, w * 0.045)
        for lx in (-w * 0.42, w * 0.42):
            for lz in (-d * 0.36, d * 0.36):
                self._add_box(cp, cn, cuv, cidx, (lx, leg_h / 2.0, lz), (leg_w, leg_h, leg_w), self.UV_METAL)
        if w >= 0.95:
            self._add_box(cp, cn, cuv, cidx, (0.0, leg_h / 2.0, 0.0), (leg_w * 0.85, leg_h, leg_w * 0.85), self.UV_METAL)

        drawer_count = spec.get("drawer_count", 0)
        external_drawer = bool(spec.get("external_drawer", False))
        door_count = max(2, spec.get("door_count", 3 if w >= 0.95 else 2))
        door_style = spec.get("door_style", "smooth")
        open_center_niche = bool(spec.get("open_center_niche", False))
        door_bay_h = body_h

        if drawer_count > 0 and external_drawer:
            drawer_bay_h = min(0.17, body_h * 0.22)
            door_bay_h = body_h - drawer_bay_h
            sep_y = leg_h + door_bay_h
            self._add_box(cp, cn, cuv, cidx, (0.0, sep_y, -0.014), (w * 0.96 - side_t, 0.018, max(0.08, d - 0.03)), self.UV_INTERIOR)
            gap = 0.008
            dw = (w * 0.94 - gap * (drawer_count - 1)) / drawer_count
            dh = drawer_bay_h * 0.82
            start_dx = -((dw * drawer_count + gap * (drawer_count - 1)) / 2.0) + dw / 2.0
            dy = sep_y + drawer_bay_h * 0.48
            for i in range(drawer_count):
                parts.append(
                    self._add_sliding_drawer_part(
                        i + 1,
                        f"Ngăn kéo {i + 1}",
                        start_dx + i * (dw + gap),
                        dy,
                        d / 2.0 - 0.008,
                        dw,
                        dh,
                        d,
                    )
                )
        elif drawer_count > 0:
            # Concealed upper organizer drawer behind front doors (keeps exterior doors full-height like real photo)
            inner_w = max(0.18, w * 0.44 - side_t)
            inner_h = min(0.11, body_h * 0.16)
            parts.append(
                self._add_sliding_drawer_part(
                    1,
                    "Ngăn kéo ẩn trên",
                    0.0,
                    leg_h + body_h - inner_h * 0.72,
                    d / 2.0 - 0.034,
                    inner_w,
                    inner_h,
                    d * 0.86,
                )
            )

        shelf_n = spec.get("shelf_count") or (6 if h >= 1.5 else (4 if h >= 1.0 else 3))
        self._build_door_pair_or_row(
            parts,
            carcass,
            w,
            d,
            leg_h + side_t,
            door_bay_h - side_t,
            door_count,
            side_t=side_t,
            louver_slats=(6 if door_bay_h < 1.1 else 8) if door_style == "louver" else 0,
            shelf_count=shelf_n,
            door_style=door_style,
            open_center_niche=open_center_niche,
        )
        return parts

    # 2. Articulated Wardrobe / Closet (Hollow + Partition + Top Shelf + Clothes Rail + Hinged Doors + Optional Inner Drawer)
    def _build_wardrobe_parts(self, w: float, d: float, h: float, spec: Dict[str, Any]) -> List[Dict[str, Any]]:
        carcass = self._new_part("Carcass")
        parts: List[Dict[str, Any]] = [carcass]
        cp, cn, cuv, cidx = carcass["positions"], carcass["normals"], carcass["uvs"], carcass["indices"]

        plinth_h = max(0.06, h * 0.045)
        crown_h = 0.028
        side_t = 0.020
        body_h = h - plinth_h - crown_h

        self._add_box(cp, cn, cuv, cidx, (0.0, plinth_h / 2.0, -0.01), (w * 0.96, plinth_h, d * 0.94), self.UV_METAL)
        self._add_hollow_carcass(carcass, w, d, plinth_h, body_h, top_t=crown_h, side_t=side_t)

        usable_w = w * 0.98 - side_t * 2.0
        usable_d = max(0.10, d - 0.06)
        shelf_zc = -0.022

        door_count = max(2, spec.get("door_count", 3 if w >= 1.08 else 2))
        door_style = spec.get("door_style", "smooth")
        open_center_niche = bool(spec.get("open_center_niche", False))
        drawer_count = int(spec.get("drawer_count", 0) or 0)

        # 4-door tall storage wardrobe with open center display niche (e.g. DeSpace Tower):
        # pure 2x2 hinged doors + horizontal shelves + open center niche, zero intersecting rods/drawers.
        if door_count == 4 and open_center_niche:
            self._build_door_pair_or_row(
                parts,
                carcass,
                w,
                d,
                plinth_h + side_t,
                body_h - side_t,
                door_count,
                side_t=side_t,
                door_t=0.016,
                louver_slats=6 if door_style == "louver" else 0,
                handle_tall=True,
                shelf_count=spec.get("shelf_count") or 6,
                door_style=door_style,
                open_center_niche=True,
            )
            return parts

        if door_count == 2 and drawer_count > 0:
            # 2-door wardrobe with full-width mid-height hidden locking drawer (e.g. DeSpace Vault):
            # upper clothes hanging compartment, mid-height full-width shelf + locking drawer, lower shelves.
            top_rail_y = plinth_h + body_h * 0.88
            mid_shelf_y = plinth_h + body_h * 0.50
            low_shelf_y = plinth_h + body_h * 0.22
            drawer_h = body_h * 0.13
            drawer_cy = mid_shelf_y - drawer_h / 2.0 - 0.016
            self._add_box(cp, cn, cuv, cidx, (0.0, top_rail_y, 0.0), (usable_w * 0.92, 0.022, 0.022), self.UV_METAL)
            self._add_box(cp, cn, cuv, cidx, (0.0, mid_shelf_y, shelf_zc), (usable_w, 0.018, usable_d), self.UV_INTERIOR)
            self._add_box(cp, cn, cuv, cidx, (0.0, low_shelf_y, shelf_zc), (usable_w, 0.018, usable_d), self.UV_INTERIOR)
            parts.append(
                self._add_sliding_drawer_part(
                    1,
                    "Ngăn kéo ẩn bảo mật",
                    0.0,
                    drawer_cy,
                    d / 2.0 - 0.036,
                    usable_w * 0.94,
                    drawer_h,
                    d * 0.85,
                )
            )
        else:
            # Upper compartment shelf + metallic clothes hanging rail inside
            top_shelf_y = plinth_h + body_h * 0.78
            self._add_box(cp, cn, cuv, cidx, (0.0, top_shelf_y, shelf_zc), (usable_w, 0.018, usable_d), self.UV_INTERIOR)

            if door_count >= 2:
                part_x = usable_w * 0.08 if door_count == 2 else -usable_w * 0.16
                self._add_box(cp, cn, cuv, cidx, (part_x, plinth_h + body_h / 2.0, shelf_zc), (0.018, body_h - side_t, usable_d), self.UV_INTERIOR)
                rail_w = (part_x - (-usable_w / 2.0)) - 0.03 if door_count == 2 else (usable_w / 2.0 - part_x) - 0.04
                rail_cx = (-usable_w / 2.0 + part_x) / 2.0 if door_count == 2 else (part_x + usable_w / 2.0) / 2.0
                self._add_box(cp, cn, cuv, cidx, (rail_cx, top_shelf_y - 0.065, 0.0), (max(0.15, rail_w), 0.022, 0.022), self.UV_METAL)
                fold_cx = (part_x + usable_w / 2.0) / 2.0 if door_count == 2 else (-usable_w / 2.0 + part_x) / 2.0
                fold_w = abs(usable_w - abs(rail_w)) - 0.04
                for frac in (0.34, 0.56):
                    self._add_box(cp, cn, cuv, cidx, (fold_cx, plinth_h + body_h * frac, shelf_zc), (max(0.14, fold_w), 0.016, usable_d), self.UV_INTERIOR)
                if drawer_count > 0:
                    parts.append(
                        self._add_sliding_drawer_part(
                            1,
                            "Ngăn kéo ẩn",
                            fold_cx,
                            plinth_h + body_h * 0.12,
                            d / 2.0 - 0.036,
                            max(0.14, fold_w * 0.92),
                            body_h * 0.10,
                            d * 0.85,
                        )
                    )
            else:
                self._add_box(cp, cn, cuv, cidx, (0.0, top_shelf_y - 0.065, 0.0), (usable_w * 0.92, 0.022, 0.022), self.UV_METAL)

        gap = 0.006
        door_w = (w * 0.96 - gap * (door_count - 1)) / door_count
        door_h = body_h * 0.96
        start_x = -((door_w * door_count + gap * (door_count - 1)) / 2.0) + door_w / 2.0
        door_y = plinth_h + body_h / 2.0
        front_z = d / 2.0 - 0.008

        for i in range(door_count):
            dx = start_x + i * (door_w + gap)
            hinge_side = "R" if ((door_count == 3 and i == 2) or (door_count != 3 and i % 2 == 1)) else "L"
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
                    door_t=0.016,
                    louver_slats=7 if door_style == "louver" else 0,
                    handle_tall=True,
                    door_style=door_style,
                )
            )
        return parts

    # 3. Articulated Bookcase (Ladder A-Frame / Open Shelving / Hybrid Open Top + Doors Bottom / Framed Glass Display)
    def _build_bookcase_parts(self, w: float, d: float, h: float, spec: Dict[str, Any]) -> List[Dict[str, Any]]:
        carcass = self._new_part("Carcass")
        parts: List[Dict[str, Any]] = [carcass]
        cp, cn, cuv, cidx = carcass["positions"], carcass["normals"], carcass["uvs"], carcass["indices"]

        mode = spec.get("bookcase_mode", "open_shelving")
        panel_t = 0.020
        shelf_count = spec.get("shelf_count") or (5 if h >= 1.35 else 4)

        if mode == "ladder_a_frame":
            # Smooth angled A-Frame corner ladder bookshelf (continuous diagonal rails, crisp open shelves, 0 drawers)
            n_tiers = max(4, min(6, shelf_count))
            tier_h = (h - panel_t) / n_tiers
            left_x = -w / 2.0
            # Tall left outer stile + partial back spine
            self._add_box(cp, cn, cuv, cidx, (left_x + panel_t / 2.0, h / 2.0, 0.0), (panel_t, h, d), self.UV_SIDE)
            self._add_box(cp, cn, cuv, cidx, (left_x + w * 0.22, h * 0.48, -d / 2.0 + 0.008), (w * 0.40, h * 0.92, 0.012), self.UV_BACK)
            for s in range(n_tiers):
                t_bot = s / n_tiers
                tier_w = w * max(0.30, 1.0 - t_bot * 0.72)
                sy = s * tier_h + panel_t / 2.0
                cx = left_x + tier_w / 2.0
                self._add_box(cp, cn, cuv, cidx, (cx, sy, 0.0), (tier_w, panel_t, d), self.UV_TOP)
                # Interior vertical cubby divider inside bottom wider tiers
                if s < n_tiers - 2:
                    self._add_box(cp, cn, cuv, cidx, (left_x + tier_w * 0.52, s * tier_h + tier_h / 2.0, 0.0), (panel_t * 0.85, tier_h, d * 0.94), self.UV_INTERIOR)
            # Clean diagonal twin side rails along the sloped edge (front + back)
            slope_n = 28
            x_top = left_x + w * 0.28
            x_bot = left_x + w - panel_t * 0.5
            for k in range(slope_n):
                u = k / (slope_n - 1)
                rx = x_top + u * (x_bot - x_top)
                ry = (h - panel_t) * (1.0 - u) + tier_h * 0.15
                self._add_box(cp, cn, cuv, cidx, (rx, ry, d / 2.0 - 0.012), ((x_bot - x_top) / slope_n * 1.4, panel_t * 1.4, 0.022), self.UV_TOP)
                self._add_box(cp, cn, cuv, cidx, (rx, ry, -d / 2.0 + 0.012), ((x_bot - x_top) / slope_n * 1.4, panel_t * 1.4, 0.022), self.UV_TOP)
            return parts

        leg_h = max(0.07, h * 0.07)
        body_h = h - leg_h
        door_count = spec.get("door_count", 0)

        # Left & Right outer panels + recessed back board
        self._add_box(cp, cn, cuv, cidx, (-w / 2.0 + panel_t / 2.0, leg_h + body_h / 2.0, 0.0), (panel_t, body_h, d), self.UV_SIDE)
        self._add_box(cp, cn, cuv, cidx, (w / 2.0 - panel_t / 2.0, leg_h + body_h / 2.0, 0.0), (panel_t, body_h, d), self.UV_SIDE)
        self._add_box(cp, cn, cuv, cidx, (0.0, leg_h + body_h / 2.0, -d / 2.0 + 0.008), (w - panel_t * 2.0, body_h - panel_t, 0.012), self.UV_BACK)
        # 4 Metal legs
        leg_sz = min(0.038, w * 0.05)
        for lx in (-w * 0.42, w * 0.42):
            for lz in (-d * 0.36, d * 0.36):
                self._add_box(cp, cn, cuv, cidx, (lx, leg_h / 2.0, lz), (leg_sz, leg_h, leg_sz), self.UV_METAL)

        if mode == "hybrid_open_top_doors_bottom" and door_count >= 2:
            # Upper open asymmetrical display shelves + Lower enclosed cabinet doors (e.g. Aura Display Bookcase)
            lower_h = body_h * 0.40
            upper_h = body_h - lower_h
            split_y = leg_h + lower_h
            # Top board, split board, bottom board
            self._add_box(cp, cn, cuv, cidx, (0.0, leg_h + panel_t / 2.0, -0.01), (w - panel_t * 0.2, panel_t, d - 0.02), self.UV_TOP)
            self._add_box(cp, cn, cuv, cidx, (0.0, split_y, 0.0), (w - panel_t * 0.2, panel_t, d), self.UV_TOP)
            self._add_box(cp, cn, cuv, cidx, (0.0, h - panel_t / 2.0, 0.0), (w - panel_t * 0.2, panel_t, d), self.UV_TOP)
            # Upper open tier shelf + subtle asymmetric vertical cubby divider
            mid_upper_y = split_y + upper_h * 0.50
            self._add_box(cp, cn, cuv, cidx, (0.0, mid_upper_y, 0.0), (w - panel_t * 2.0, panel_t * 0.85, d), self.UV_TOP)
            self._add_box(cp, cn, cuv, cidx, (-w * 0.14, (mid_upper_y + h) / 2.0, 0.0), (panel_t * 0.8, upper_h * 0.48, d * 0.96), self.UV_INTERIOR)
            self._add_box(cp, cn, cuv, cidx, (w * 0.14, (split_y + mid_upper_y) / 2.0, 0.0), (panel_t * 0.8, upper_h * 0.48, d * 0.96), self.UV_INTERIOR)
            # Lower interior divider & shelf
            self._add_box(cp, cn, cuv, cidx, (0.0, leg_h + lower_h * 0.50, -0.018), (w - panel_t * 2.0, panel_t * 0.8, d - 0.04), self.UV_INTERIOR)
            # Lower hinged doors
            gap = 0.006
            dw = (w - panel_t * 2.0 - gap * (door_count - 1)) / door_count
            dh = lower_h * 0.94
            start_x = -((dw * door_count + gap * (door_count - 1)) / 2.0) + dw / 2.0
            for i in range(door_count):
                hinge_side = "L" if i % 2 == 0 else "R"
                parts.append(
                    self._add_hinged_door_part(
                        i + 1,
                        f"Cánh tủ dưới {i + 1}",
                        hinge_side,
                        start_x + i * (dw + gap),
                        leg_h + lower_h / 2.0,
                        d / 2.0 - 0.009,
                        dw,
                        dh,
                        door_t=0.015,
                        door_style="smooth",
                    )
                )
            return parts

        if mode == "glass_upper_wood_lower" and door_count >= 2:
            # Upper framed glass doors showing interior books/shelves + Lower solid wood doors (e.g. Shelvo)
            lower_h = body_h * 0.36
            upper_h = body_h - lower_h
            for s in range(shelf_count):
                sy = leg_h + panel_t / 2.0 + s * ((body_h - panel_t) / max(1, shelf_count - 1))
                self._add_box(cp, cn, cuv, cidx, (0.0, sy, -0.012), (w - panel_t * 0.2, panel_t, d - 0.024), self.UV_TOP)
            gap = 0.006
            dw = (w - panel_t * 2.0 - gap * (door_count - 1)) / door_count
            start_x = -((dw * door_count + gap * (door_count - 1)) / 2.0) + dw / 2.0
            d_idx = 1
            for tier_cy, tier_h, style in [
                (leg_h + lower_h + upper_h / 2.0, upper_h * 0.95, "glass_window"),
                (leg_h + lower_h / 2.0, lower_h * 0.94, "smooth"),
            ]:
                for i in range(door_count):
                    hinge_side = "L" if i % 2 == 0 else "R"
                    parts.append(
                        self._add_hinged_door_part(
                            d_idx,
                            f"Cánh tủ sách {d_idx}",
                            hinge_side,
                            start_x + i * (dw + gap),
                            tier_cy,
                            d / 2.0 - 0.009,
                            dw,
                            tier_h,
                            door_t=0.014,
                            handle_tall=(style == "glass_window"),
                            door_style=style,
                        )
                    )
                    d_idx += 1
            return parts

        # Standard Open Shelving Bookcase (+ optional explicit drawer ONLY if spec requests >0)
        for s in range(shelf_count + 1):
            sy = leg_h + panel_t / 2.0 + s * ((body_h - panel_t) / max(1, shelf_count))
            self._add_box(cp, cn, cuv, cidx, (0.0, sy, 0.0), (w - panel_t * 0.2, panel_t, d), self.UV_TOP)
        # Mid vertical dividers for clean cubby grid aesthetic
        for s in range(min(2, max(1, shelf_count - 1))):
            sy_low = leg_h + s * (body_h / max(1, shelf_count))
            tier_h = body_h / max(1, shelf_count)
            self._add_box(cp, cn, cuv, cidx, (0.0, sy_low + tier_h / 2.0, 0.0), (panel_t * 0.85, tier_h - panel_t, d * 0.96), self.UV_INTERIOR)

        if door_count > 0:
            gap = 0.006
            dw = (w - panel_t * 2.0 - gap * (door_count - 1)) / door_count
            dh = body_h * 0.94
            start_x = -((dw * door_count + gap * (door_count - 1)) / 2.0) + dw / 2.0
            for i in range(door_count):
                hinge_side = "L" if i % 2 == 0 else "R"
                parts.append(
                    self._add_hinged_door_part(
                        i + 1,
                        f"Cánh tủ sách {i + 1}",
                        hinge_side,
                        start_x + i * (dw + gap),
                        leg_h + body_h / 2.0,
                        d / 2.0 - 0.009,
                        dw,
                        dh,
                        door_t=0.014,
                        handle_tall=True,
                        door_style=spec.get("door_style", "smooth"),
                    )
                )
        elif spec.get("drawer_count", 0) > 0:
            drawer_h = (body_h - panel_t) / max(1, shelf_count) - panel_t
            parts.append(
                self._add_sliding_drawer_part(
                    1,
                    "Ngăn kéo đáy",
                    0.0,
                    leg_h + panel_t + drawer_h / 2.0,
                    d / 2.0 - 0.009,
                    w - panel_t * 2.0 - 0.008,
                    drawer_h * 0.94,
                    d,
                )
            )
        return parts

    # 4. Articulated Multi-Drawer Dresser & Optional Sliding Barn Door Sideboard
    def _build_chest_of_drawers_parts(self, w: float, d: float, h: float, spec: Dict[str, Any]) -> List[Dict[str, Any]]:
        carcass = self._new_part("Carcass")
        parts: List[Dict[str, Any]] = [carcass]
        cp, cn, cuv, cidx = carcass["positions"], carcass["normals"], carcass["uvs"], carcass["indices"]

        leg_h = max(0.06, min(0.11, h * 0.11))
        top_t = 0.024
        side_t = 0.018
        body_h = h - leg_h - top_t

        self._add_hollow_carcass(carcass, w, d, leg_h, body_h, top_t=top_t, side_t=side_t)

        leg_w = min(0.042, w * 0.045)
        for lx in (-w * 0.42, w * 0.42):
            for lz in (-d * 0.36, d * 0.36):
                self._add_box(cp, cn, cuv, cidx, (lx, leg_h / 2.0, lz), (leg_w, leg_h, leg_w), self.UV_METAL)

        usable_w = w * 0.96 - side_t * 2.0
        usable_d = max(0.08, d - 0.05)
        shelf_zc = -0.02
        drawer_total = max(1, spec.get("drawer_count", 4))
        has_barn = bool(spec.get("has_sliding_door", False))

        if has_barn:
            # Drawers on Left Bay, open adjustable shelves + horizontal Sliding Barn Door on Right Bay!
            self._add_box(cp, cn, cuv, cidx, (0.0, leg_h + body_h / 2.0, shelf_zc), (side_t, body_h - side_t, usable_d), self.UV_INTERIOR)
            for s in (1, 2):
                sy = leg_h + s * (body_h / 3.0)
                self._add_box(cp, cn, cuv, cidx, (usable_w * 0.25, sy, shelf_zc), (usable_w * 0.48, 0.016, usable_d), self.UV_INTERIOR)
            # Top steel barn track rail
            self._add_box(cp, cn, cuv, cidx, (0.0, h - top_t - 0.015, d / 2.0 + 0.008), (w * 0.96, 0.014, 0.012), self.UV_METAL)
            barn_w = usable_w * 0.50
            parts.append(
                self._add_sliding_barn_door_part(
                    1,
                    "Cánh lùa Barn Door",
                    usable_w * 0.25,
                    leg_h + body_h / 2.0,
                    d / 2.0 + 0.002,
                    barn_w,
                    body_h * 0.93,
                    slide_dx=-usable_w * 0.48,
                )
            )
            cols = 1
            rows = max(2, drawer_total)
            col_cx_list = [-usable_w * 0.25]
            col_w = usable_w * 0.46
        else:
            cols = 2 if (drawer_total >= 6 or (drawer_total % 2 == 0 and w >= 1.05)) else 1
            rows = max(1, (drawer_total + cols - 1) // cols)
            if cols == 2:
                self._add_box(cp, cn, cuv, cidx, (0.0, leg_h + body_h / 2.0, shelf_zc), (side_t, body_h - side_t, usable_d), self.UV_INTERIOR)
                gap_c = 0.022
                col_w = (usable_w - gap_c) / 2.0
                col_cx_list = [-(col_w + gap_c) / 2.0, (col_w + gap_c) / 2.0]
            else:
                col_w = usable_w - 0.006
                col_cx_list = [0.0]

        gap_r = 0.010
        inner_bay_h = body_h - side_t * 1.4
        dh = (inner_bay_h - gap_r * (rows - 1)) / rows
        d_idx = 1
        for r in range(rows):
            cy = leg_h + body_h - side_t * 0.8 - r * (dh + gap_r) - dh / 2.0
            for c_idx, cx in enumerate(col_cx_list):
                if d_idx > drawer_total:
                    break
                parts.append(
                    self._add_sliding_drawer_part(
                        d_idx,
                        f"Ngăn kéo {d_idx}",
                        cx,
                        cy,
                        d / 2.0 - 0.008,
                        col_w,
                        dh,
                        d,
                    )
                )
                d_idx += 1
        return parts

    # 5. Articulated Kitchen Cabinet / Sideboard
    def _build_cabinet_parts(self, w: float, d: float, h: float, spec: Dict[str, Any], name: str = "") -> List[Dict[str, Any]]:
        carcass = self._new_part("Carcass")
        parts: List[Dict[str, Any]] = [carcass]
        cp, cn, cuv, cidx = carcass["positions"], carcass["normals"], carcass["uvs"], carcass["indices"]

        plinth_h = max(0.06, min(0.11, h * 0.11))
        top_t = 0.024
        side_t = 0.018
        body_h = h - plinth_h - top_t

        self._add_hollow_carcass(carcass, w, d, plinth_h, body_h, top_t=top_t, side_t=side_t)

        leg_sz = min(0.045, min(w, d) * 0.08)
        for lx in (-w * 0.42, w * 0.42):
            for lz in (-d * 0.36, d * 0.36):
                self._add_box(cp, cn, cuv, cidx, (lx, plinth_h / 2.0, lz), (leg_sz, plinth_h, leg_sz), self.UV_METAL)

        door_count = max(2, spec.get("door_count", 3 if w >= 1.25 else 2))
        shelf_n = spec.get("shelf_count") or (6 if h >= 1.15 else 3)
        door_style = spec.get("door_style", "smooth")
        open_center_niche = bool(spec.get("open_center_niche", False))
        self._build_door_pair_or_row(
            parts,
            carcass,
            w,
            d,
            plinth_h + side_t,
            body_h - side_t,
            door_count,
            side_t=side_t,
            louver_slats=6 if door_style == "louver" else 0,
            shelf_count=shelf_n,
            door_style=door_style,
            open_center_niche=open_center_niche,
        )
        return parts

    # 4. Sofa
    def _build_sofa_mesh(self, w: float, d: float, h: float):
        p, n, uv, idx = [], [], [], []
        leg_h = max(0.07, h * 0.12)
        deck_h = h * 0.14
        cushion_h = h * 0.17
        arm_w = max(0.10, w * 0.10)
        arm_h = leg_h + deck_h + cushion_h + h * 0.14
        back_h = h - leg_h - deck_h

        # Timber / upholstered base deck
        self._add_box(p, n, uv, idx, (0, leg_h + deck_h / 2, 0), (w - arm_w * 1.6, deck_h, d * 0.92), self.UV_SIDE)
        # 2 or 3 Seat Cushions
        cush_n = 3 if w >= 1.95 else 2
        inner_w = w - arm_w * 2
        cw = (inner_w - 0.012 * (cush_n - 1)) / cush_n
        sx = -inner_w / 2 + cw / 2
        for i in range(cush_n):
            cx = sx + i * (cw + 0.012)
            self._add_box(p, n, uv, idx, (cx, leg_h + deck_h + cushion_h / 2, d * 0.04), (cw, cushion_h, d * 0.78), self.UV_FRONT)
            # Matching Backrest Cushion
            self._add_box(p, n, uv, idx, (cx, leg_h + deck_h + cushion_h + back_h * 0.34, -d * 0.28), (cw * 0.98, back_h * 0.68, d * 0.20), self.UV_BACK)

        # Backrest Frame
        self._add_box(p, n, uv, idx, (0, leg_h + deck_h + back_h / 2, -d / 2 + d * 0.09), (w, back_h, d * 0.18), self.UV_BACK)
        # Left & Right Armrests
        self._add_box(p, n, uv, idx, (-w / 2 + arm_w / 2, leg_h + (arm_h - leg_h) / 2, 0), (arm_w, arm_h - leg_h, d * 0.94), self.UV_SIDE)
        self._add_box(p, n, uv, idx, (w / 2 - arm_w / 2, leg_h + (arm_h - leg_h) / 2, 0), (arm_w, arm_h - leg_h, d * 0.94), self.UV_SIDE)
        # 4 Legs
        leg_sz = min(0.045, min(w, d) * 0.06)
        for lx in (-w * 0.43, w * 0.43):
            for lz in (-d * 0.38, d * 0.38):
                self._add_box(p, n, uv, idx, (lx, leg_h / 2, lz), (leg_sz, leg_h, leg_sz), self.UV_METAL)
        return p, n, uv, idx

    # 5. Table / Desk
    def _build_table_mesh(self, w: float, d: float, h: float):
        p, n, uv, idx = [], [], [], []
        top_thick = max(0.025, min(h * 0.07, 0.055))
        self._add_box(p, n, uv, idx, (0, h - top_thick / 2, 0), (w, top_thick, d), self.UV_TOP)
        leg_h = h - top_thick
        leg_sz = max(0.035, min(w, d) * 0.075)
        offset_x = max(0.05, w / 2 - leg_sz / 2 - w * 0.05)
        offset_z = max(0.05, d / 2 - leg_sz / 2 - d * 0.05)
        for lx in (-offset_x, offset_x):
            for lz in (-offset_z, offset_z):
                self._add_box(p, n, uv, idx, (lx, leg_h / 2, lz), (leg_sz, leg_h, leg_sz), self.UV_SIDE)
        apron_thick = max(0.018, top_thick * 0.65)
        apron_h = max(0.04, leg_h * 0.12)
        if w - leg_sz * 2 > 0.08:
            self._add_box(p, n, uv, idx, (0, h - top_thick - apron_h / 2, offset_z), (w - offset_x * 0.35, apron_h, apron_thick), self.UV_FRONT)
            self._add_box(p, n, uv, idx, (0, h - top_thick - apron_h / 2, -offset_z), (w - offset_x * 0.35, apron_h, apron_thick), self.UV_FRONT)
        return p, n, uv, idx

    # 6. Chair / Lounge / Ottoman
    def _build_chair_mesh(self, w: float, d: float, h: float):
        p, n, uv, idx = [], [], [], []
        is_stool = h <= 0.55
        seat_h = h if is_stool else h * 0.48
        seat_thick = max(0.05, h * 0.09)
        self._add_box(p, n, uv, idx, (0, seat_h - seat_thick / 2, 0), (w, seat_thick, d * 0.94), self.UV_FRONT)
        if not is_stool:
            back_h = h - seat_h
            self._add_box(p, n, uv, idx, (0, seat_h + back_h * 0.52, -d / 2 + 0.035), (w * 0.92, back_h * 0.88, 0.055), self.UV_BACK)
        leg_h = max(0.08, seat_h - seat_thick)
        leg_sz = max(0.03, min(w, d) * 0.075)
        offset_x = w * 0.41
        offset_z = d * 0.39
        for lx in (-offset_x, offset_x):
            for lz in (-offset_z, offset_z):
                self._add_box(p, n, uv, idx, (lx, leg_h / 2, lz), (leg_sz, leg_h, leg_sz), self.UV_METAL)
        return p, n, uv, idx

    # 7. Legacy single-mesh fallback wrapper
    def _build_cabinet_mesh(self, w: float, d: float, h: float):
        return self._flatten_parts(self._build_cabinet_parts(w, d, h, {"door_count": 3 if w >= 1.25 else 2}))

    # 8. Bed
    def _build_bed_mesh(self, w: float, d: float, h: float):
        p, n, uv, idx = [], [], [], []
        leg_h = max(0.06, h * 0.08)
        frame_h = h * 0.20
        mattress_h = h * 0.26
        # Headboard
        self._add_box(p, n, uv, idx, (0, h / 2, -d / 2 + 0.055), (w, h, 0.11), self.UV_FRONT)
        # Frame
        self._add_box(p, n, uv, idx, (0, leg_h + frame_h / 2, 0.03), (w * 0.98, frame_h, d * 0.94), self.UV_SIDE)
        # Mattress
        self._add_box(p, n, uv, idx, (0, leg_h + frame_h + mattress_h / 2, 0.05), (w * 0.92, mattress_h, d * 0.86), self.UV_TOP)
        # Two Plush Pillows
        pw = w * 0.36
        self._add_box(p, n, uv, idx, (-w * 0.22, leg_h + frame_h + mattress_h + 0.055, -d * 0.28), (pw, 0.11, d * 0.18), self.UV_BACK)
        self._add_box(p, n, uv, idx, (w * 0.22, leg_h + frame_h + mattress_h + 0.055, -d * 0.28), (pw, 0.11, d * 0.18), self.UV_BACK)
        # Legs
        for lx in (-w * 0.44, w * 0.44):
            for lz in (-d * 0.42, d * 0.44):
                self._add_box(p, n, uv, idx, (lx, leg_h / 2, lz), (0.045, leg_h, 0.045), self.UV_METAL)
        return p, n, uv, idx

    # 9. Lamp
    def _build_lamp_mesh(self, w: float, d: float, h: float):
        p, n, uv, idx = [], [], [], []
        base_h = max(0.025, h * 0.04)
        base_r = min(w, d) * 0.38
        shade_h = h * 0.32
        shade_r = min(w, d) * 0.46
        stem_h = max(0.08, h - base_h - shade_h)
        self._add_box(p, n, uv, idx, (0, base_h / 2, 0), (base_r * 2, base_h, base_r * 2), self.UV_METAL)
        self._add_box(p, n, uv, idx, (0, base_h + stem_h / 2, 0), (0.032, stem_h, 0.032), self.UV_METAL)
        self._add_box(p, n, uv, idx, (0, h - shade_h / 2, 0), (shade_r * 2, shade_h, shade_r * 2), self.UV_FRONT)
        return p, n, uv, idx
