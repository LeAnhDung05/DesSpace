"""
DeSpace 3D Studio — Hybrid Parametric Procedural 3D & Cloud AI Image-to-3D Engine v3.1.

Constructs high-fidelity PBR 3D models (.glb binary + Apple AR Quick Look .usdz)
from 1–5 product photos and exact physical dimensions, combining:
- Offline Parametric Procedural Furniture Architecture (geometry_builders.py)
- Optional Cloud AI Image-to-3D (cloud_ai_3d.py) with 1:1 physical meter calibration
- Khronos glTF 2.0 binary (.glb) and Apple 64-byte aligned (.usdz) packers (exporters_3d.py)
"""

import io
import os
import re
import math
import urllib.request
from pathlib import Path
from typing import Dict, Any, Tuple, List, Optional, Callable
from PIL import Image, ImageDraw

from desktop_app.config import Config
from desktop_app.core.cloud_ai_3d import (
    CloudAI3DMixin,
    MAX_REMOTE_GLB_BYTES,
    MAX_REMOTE_IMG_BYTES,
    _safe_http_read,
)
from desktop_app.core.geometry_builders import FurnitureGeometryMixin
from desktop_app.core.exporters_3d import Exporters3DMixin


class ReconstructionEngine(CloudAI3DMixin, FurnitureGeometryMixin, Exporters3DMixin):
    """
    3D Reconstruction Engine specialized for luxury architectural furniture products.
    Generates both WebGL/Android (.glb) and Apple iOS AR Quick Look (.usdz) assets.
    """

    def __init__(self, output_dir: Optional[Path] = None):
        self.output_dir = Path(output_dir) if output_dir else Config.OUTPUT_DIR
        self.output_dir.mkdir(parents=True, exist_ok=True)

    def reconstruct(
        self,
        product_id: int,
        sku: str,
        name: str,
        category: str,
        dimensions: Dict[str, Any],
        angles: Dict[str, Any],
        progress_callback: Optional[Callable[[int, str], None]] = None,
        description: str = "",
    ) -> Dict[str, Any]:
        """
        Execute full 3D + AR reconstruction pipeline (.GLB + .USDZ + Thumbnail).
        """
        def update_progress(p: int, msg: str):
            if progress_callback:
                progress_callback(p, msg)

        update_progress(5, f"Khởi động tiến trình tái tạo 3D & AR cho SKU: {sku}...")

        # 1. Image Ingestion & Multi-Angle Alignment
        update_progress(15, "Đang nạp và chuẩn hóa bộ ảnh sản phẩm...")
        loaded_images = self._load_angle_images(angles)

        # 2. Detect Furniture Archetype (supports both Vietnamese & English)
        archetype = self._resolve_archetype(category, name, description)

        # 3. PBR Texture Atlas Synthesis (prioritize title finish color over variant lists in description)
        update_progress(35, "Đang trích xuất chất liệu thực tế và tổng hợp Texture Atlas PBR 1024px...")
        texture_bytes = self._synthesize_pbr_texture(loaded_images, name, archetype)

        # 4. Parametric Articulated Architecture + Interior Cavity + Optional Cloud AI 3D
        dim_w = max(0.10, float(dimensions.get("width") or 100.0) / 100.0)   # meters
        dim_d = max(0.10, float(dimensions.get("depth") or 80.0) / 100.0)
        dim_h = max(0.10, float(dimensions.get("height") or 75.0) / 100.0)

        parts = self._build_articulated_parts(category, name, dim_w, dim_d, dim_h, description=description)
        positions, normals, uvs, indices = self._flatten_parts(parts)
        interactive_count = sum(1 for pt in parts if pt.get("interactive"))
        engine_mode = "parametric_articulated_v3" if interactive_count > 0 else "parametric_pbr_v3"

        usdz_positions, usdz_normals, usdz_uvs, usdz_indices, usdz_texture = (
            positions,
            normals,
            uvs,
            indices,
            texture_bytes,
        )
        cloud_res = self._try_cloud_ai_3d(loaded_images, dim_w, dim_d, dim_h, update_progress)
        if cloud_res is not None:
            glb_bytes, vertex_count, face_count, engine_mode = cloud_res
            extracted = self._extract_mesh_from_glb(glb_bytes)
            if extracted is not None:
                c_pos, c_norm, c_uv, c_idx, c_tex = extracted
                usdz_positions, usdz_normals, usdz_uvs, usdz_indices = c_pos, c_norm, c_uv, c_idx
                if c_tex:
                    usdz_texture = c_tex
        else:
            update_progress(
                60,
                f"Đang dựng kết cấu khoang trong & {interactive_count} khớp đóng/mở 3D ({archetype})..."
                if interactive_count > 0
                else f"Đang dựng lưới hình học 3D ({archetype}) theo kích thước thực...",
            )
            # 5. GLTF 2.0 Binary (.glb) Packaging (Multi-node Articulated Pivots + OpenAll Clip)
            update_progress(78, "Đang đóng gói tệp nhị phân Khronos glTF 2.0 (.GLB) chuẩn tương tác 3D...")
            glb_bytes = self._pack_glb_articulated(parts, texture_bytes, name)
            vertex_count = len(positions) // 3
            face_count = len(indices) // 3

        safe_sku = "".join(c for c in sku if c.isalnum() or c in ("-", "_")).strip() or f"PROD-{product_id}"
        glb_filename = f"{safe_sku}.glb"
        glb_path = self.output_dir / glb_filename
        with open(glb_path, "wb") as f:
            f.write(glb_bytes)

        # 6. Apple AR Quick Look (.usdz) 64-byte Aligned Packaging
        update_progress(88, "Đang đóng gói tệp Apple AR Quick Look (.USDZ chuẩn 64-byte aligned)...")
        usdz_bytes = self._pack_usdz(
            usdz_positions, usdz_normals, usdz_uvs, usdz_indices, usdz_texture, safe_sku
        )
        usdz_filename = f"{safe_sku}.usdz"
        usdz_path = self.output_dir / usdz_filename
        with open(usdz_path, "wb") as f:
            f.write(usdz_bytes)

        # 7. Generate 2D Thumbnail Render
        update_progress(95, "Đang kết xuất ảnh xem trước 2D (Thumbnail Preview)...")
        thumb_filename = f"{safe_sku}_thumb.png"
        thumb_path = self.output_dir / thumb_filename
        self._generate_thumbnail(loaded_images, thumb_path, name, dim_w * 100, dim_d * 100, dim_h * 100)

        file_size = len(glb_bytes)
        usdz_size = len(usdz_bytes)

        update_progress(
            100,
            f"Đã hoàn thành 3D [{engine_mode}] (.GLB {file_size // 1024}KB + .USDZ {usdz_size // 1024}KB, {vertex_count} vertices)"
        )

        return {
            "success": True,
            "product_id": product_id,
            "sku": sku,
            "archetype": archetype,
            "engine_mode": engine_mode,
            "interactive_parts": interactive_count,
            "glb_path": str(glb_path),
            "glb_filename": glb_filename,
            "usdz_path": str(usdz_path),
            "usdz_filename": usdz_filename,
            "usdz_size_bytes": usdz_size,
            "thumbnail_path": str(thumb_path),
            "vertex_count": vertex_count,
            "face_count": face_count,
            "file_size_bytes": file_size,
            "dimensions": {
                "width_m": round(dim_w, 4),
                "depth_m": round(dim_d, 4),
                "height_m": round(dim_h, 4),
                "unit": "meters",
            },
        }

    # -------------------------------------------------------------------------
    # Archetype Resolution (Bilingual VI / EN)
    # -------------------------------------------------------------------------
    def _resolve_archetype(self, category: str, name: str = "", description: str = "") -> str:
        text = re.sub(r"<[^>]+>", " ", f"{category} {name}").lower()
        if any(k in text for k in ["tủ giày", "tu giay", "shoe"]):
            return "shoe_cabinet"
        if any(k in text for k in ["tủ quần áo", "tu quan ao", "wardrobe", "closet", "armoire"]):
            return "wardrobe"
        if any(k in text for k in ["kệ sách", "ke sach", "tủ sách", "tu sach", "trưng bày", "bookcase", "bookshelf", "shelf", "shelving"]):
            return "bookcase"
        if any(k in text for k in ["chest-of-drawers", "dresser", "ngăn kéo", "ngan keo"]) and (
            any(k in text for k in ["cánh lùa", "canh lua", "barn door", "chest-of-drawers", "dresser"])
            or not any(k in text for k in ["bếp", "bep", "kitchen", "cánh", "canh"])
        ):
            return "chest_of_drawers"
        if any(k in text for k in ["sofa", "couch", "sectional", "văng"]):
            return "sofa"
        if any(k in text for k in ["ghế", "ghe", "đôn", "don", "chair", "stool", "lounge", "armchair", "ottoman", "bench"]):
            return "chair"
        if any(k in text for k in ["bàn", "ban ", "table", "desk", "console"]):
            return "table"
        if any(k in text for k in ["giường", "giuong", "bed"]):
            return "bed"
        if any(k in text for k in ["đèn", "den ", "lamp", "light", "pendant"]):
            return "lamp"
        return "cabinet"

    # -------------------------------------------------------------------------
    # Internal Image Loading
    # -------------------------------------------------------------------------
    def _load_angle_images(self, angles: Dict[str, Any]) -> Dict[str, Image.Image]:
        images = {}
        for key in ["front", "perspective", "side", "back", "top"]:
            entry = angles.get(key)
            img = None
            if entry:
                url_or_path = ""
                if isinstance(entry, dict):
                    url_or_path = entry.get("path") or entry.get("url") or ""
                elif isinstance(entry, str):
                    url_or_path = entry

                if url_or_path:
                    try:
                        if url_or_path.startswith("http://") or url_or_path.startswith("https://"):
                            req = urllib.request.Request(
                                url_or_path,
                                headers={"User-Agent": "DeSpace-3D-Studio-Desktop/3.1"}
                            )
                            img_bytes = _safe_http_read(req, timeout=12, max_bytes=MAX_REMOTE_IMG_BYTES, https_only=False)
                            with Image.open(io.BytesIO(img_bytes)) as im:
                                img = im.convert("RGBA")
                        elif os.path.exists(url_or_path):
                            with Image.open(url_or_path) as im:
                                img = im.convert("RGBA")
                    except Exception as e:
                        print(f"Warning: Failed to load image for angle '{key}': {e}")

            if img is not None:
                images[key] = img

        return images

    def _extract_dominant_color(
        self, img: Optional[Image.Image], fallback: Tuple[int, int, int]
    ) -> Tuple[int, int, int]:
        """
        Sample central furniture body pixels while ignoring studio backdrops and highlights
        to match authentic wood/lacquer color without copying 2D scene clutter.
        """
        if img is None:
            return fallback
        try:
            small = img.convert("RGBA").resize((64, 64), Image.Resampling.BILINEAR)
            pixels = []
            # Focus tightly on lower-middle torso where the cabinet facade sits (avoiding wall art/decor above)
            for y in range(24, 48):
                for x in range(14, 50):
                    r, g, b, a = small.getpixel((x, y))
                    if a < 128:
                        continue
                    # Ignore near-white / studio ivory backgrounds
                    if r > 232 and g > 228 and b > 220:
                        continue
                    # Ignore pure black shadows
                    if r < 14 and g < 14 and b < 14:
                        continue
                    pixels.append((r, g, b))
            if len(pixels) >= 20:
                pixels_sorted_r = sorted(p[0] for p in pixels)
                pixels_sorted_g = sorted(p[1] for p in pixels)
                pixels_sorted_b = sorted(p[2] for p in pixels)
                mid = len(pixels) // 2
                # Blend median and mean for stable natural timber color
                avg_r = (pixels_sorted_r[mid] + sum(p[0] for p in pixels) // len(pixels)) // 2
                avg_g = (pixels_sorted_g[mid] + sum(p[1] for p in pixels) // len(pixels)) // 2
                avg_b = (pixels_sorted_b[mid] + sum(p[2] for p in pixels) // len(pixels)) // 2
                return (avg_r, avg_g, avg_b)
        except Exception:
            pass
        return fallback

    def _fill_wood_grain_rect(
        self,
        atlas: Image.Image,
        box: Tuple[int, int, int, int],
        base_rgb: Tuple[int, int, int],
        vertical: bool = False,
        grain_amp: float = 8.5,
        phase: float = 0.0,
    ):
        """Render clean, high-resolution procedural wood/linen PBR micro-grain inside a UV quadrant."""
        x0, y0, x1, y1 = box
        draw = ImageDraw.Draw(atlas)
        br, bg, bb = base_rgb
        span = (x1 - x0) if vertical else (y1 - y0)
        for i in range(span):
            wave = (
                math.sin((i + phase) * 0.14) * (grain_amp * 0.55)
                + math.cos((i + phase) * 0.041) * (grain_amp * 0.35)
                + math.sin((i + phase) * 0.37) * (grain_amp * 0.18)
            )
            r = max(18, min(244, int(br + wave)))
            g = max(16, min(240, int(bg + wave * 0.90)))
            b = max(14, min(236, int(bb + wave * 0.80)))
            if vertical:
                draw.line([(x0 + i, y0), (x0 + i, y1 - 1)], fill=(r, g, b, 255))
            else:
                draw.line([(x0, y0 + i), (x1 - 1, y0 + i)], fill=(r, g, b, 255))

    # -------------------------------------------------------------------------
    # PBR Texture Atlas Synthesis (Clean Procedural Wood + True Photo Color Palette)
    # -------------------------------------------------------------------------
    def _synthesize_pbr_texture(
        self, loaded_images: Dict[str, Image.Image], name: str, category: str
    ) -> bytes:
        """
        Synthesize a pure, artifact-free 1024x1024 BaseColor PBR texture atlas calibrated
        from the product's real photo palette + finish keywords (zero background photo ghosting):
        - Top-Left (0..0.5, 0..0.5): Primary Front Door / Drawer Grain
        - Top-Right (0.5..1.0, 0..0.5): Clean Deep Backboard Veneer Grain
        - Bottom-Left (0..0.5, 0.5..1.0): Side Panel Vertical Grain
        - Bottom-Right (0.5..0.85, 0.5..0.85): Top Board Horizontal Grain
        - Interior Swatch (0.55..0.71, 0.85..1.0): Clean Warm Interior Cavity / Shelf Grain
        - Slat Swatch (0.72..0.85, 0.85..1.0): Dark Louver Shadow Timber
        - Metal Swatch (0.85..1.0, 0.85..1.0): Brushed Dark Bronze / Matte Black Hardware & Legs
        """
        size = Config.DEFAULT_TEXTURE_SIZE
        cat = category.lower()

        # Default architectural finish palette prioritizing title keywords (name) cleanly
        default_rgb = (128, 88, 58)  # Warm Columbia Walnut
        name_lower = re.sub(r"<[^>]+>", " ", name).lower()
        is_pure_white = any(k in name_lower for k in ["trắng", "white", "ice white", "ivory"]) and not any(
            k in name_lower for k in ["sồi", "oak", "óc chó", "walnut", "two-tone"]
        )
        is_two_tone = any(k in name_lower for k in ["two-tone", "vàng & nâu", "oak & white"])
        if any(k in name_lower for k in ["xám", "grey", "gray", "ghi", "hiện đại"]):
            default_rgb = (154, 150, 145)
        elif is_two_tone:
            default_rgb = (76, 52, 40)
        elif any(k in name_lower for k in ["wenge", "nâu trầm", "espresso"]):
            default_rgb = (68, 46, 36)
        elif any(k in name_lower for k in ["óc chó", "walnut", "mocha", "columbia"]):
            default_rgb = (124, 82, 52)
        elif any(k in name_lower for k in ["sồi", "oak", "natural", "tự nhiên", "rustic", "linear"]):
            default_rgb = (186, 150, 112)
        elif is_pure_white:
            default_rgb = (234, 232, 227)
        elif any(k in name_lower for k in ["đen", "black", "charcoal"]):
            default_rgb = (52, 47, 44)
        elif any(k in name_lower for k in ["anh đào", "cherry"]):
            default_rgb = (176, 118, 76)
        elif "sofa" in cat:
            default_rgb = (168, 154, 138)
        elif "chair" in cat:
            default_rgb = (142, 112, 84)
        elif "bed" in cat:
            default_rgb = (176, 164, 148)

        primary_photo = loaded_images.get("front") or loaded_images.get("perspective")
        sampled_rgb = self._extract_dominant_color(primary_photo, default_rgb)
        if is_pure_white:
            dom_r, dom_g, dom_b = default_rgb
        elif is_two_tone:
            dom_r, dom_g, dom_b = (76, 52, 40)
        else:
            # Anchor palette between extracted product color and clean finish base so hues stay rich & consistent
            dom_r = int(sampled_rgb[0] * 0.45 + default_rgb[0] * 0.55)
            dom_g = int(sampled_rgb[1] * 0.45 + default_rgb[1] * 0.55)
            dom_b = int(sampled_rgb[2] * 0.45 + default_rgb[2] * 0.55)
        front_rgb = (dom_r, dom_g, dom_b)
        # If two-tone white accent explicitly named with wood (e.g. "Gỗ sồi Sonoma & Trắng"), brighten front facade slightly
        if any(k in name_lower for k in ["trắng", "white"]) and any(k in name_lower for k in ["sồi", "oak"]):
            front_rgb = (min(232, dom_r + 22), min(228, dom_g + 20), min(222, dom_b + 18))

        atlas = Image.new("RGBA", (size, size), (dom_r, dom_g, dom_b, 255))
        draw = ImageDraw.Draw(atlas)
        q = size // 2
        amp = 2.0 if is_pure_white else 7.5

        # 1. Clean Procedural Wood Grain across all 4 structural quadrants (zero 2D photo artifacts!)
        self._fill_wood_grain_rect(atlas, (0, 0, q, q), front_rgb, vertical=True, grain_amp=amp, phase=0.0)
        back_rgb = (max(24, int(dom_r * 0.80)), max(20, int(dom_g * 0.78)), max(18, int(dom_b * 0.76)))
        self._fill_wood_grain_rect(atlas, (q, 0, size, q), back_rgb, vertical=False, grain_amp=min(amp, 5.0), phase=19.0)
        side_rgb = (max(24, int(dom_r * 0.95)), max(20, int(dom_g * 0.94)), max(18, int(dom_b * 0.93)))
        self._fill_wood_grain_rect(atlas, (0, q, q, size), side_rgb, vertical=True, grain_amp=amp, phase=37.0)
        top_rgb = (min(242, int(dom_r * 1.03)), min(238, int(dom_g * 1.03)), min(234, int(dom_b * 1.02)))
        self._fill_wood_grain_rect(atlas, (q, q, int(size * 0.85), int(size * 0.85)), top_rgb, vertical=False, grain_amp=min(amp, 6.5), phase=53.0)

        # Dedicated Accent Swatch at (0.85..1.0, 0.85..1.0) -> Dark Espresso / Matte Black Metal
        acc_start = int(size * 0.85)
        draw.rectangle([acc_start, acc_start, size, size], fill=(32, 28, 26, 255))
        # Dark louver slat swatch (or warm honey oak slat for Vàng & Nâu Two-Tone contrast!)
        slat_start = int(size * 0.72)
        slat_rgb = (212, 162, 102, 255) if is_two_tone else (
            max(18, int(dom_r * 0.45)), max(15, int(dom_g * 0.43)), max(13, int(dom_b * 0.41)), 255
        )
        draw.rectangle([slat_start, acc_start, acc_start - 1, size], fill=slat_rgb)
        # Warm Clean Interior Cavity / Shelf Grain Swatch at (0.55..0.71, 0.85..1.0)
        int_start = int(size * 0.55)
        int_rgb = (max(26, int(dom_r * 0.86)), max(22, int(dom_g * 0.85)), max(20, int(dom_b * 0.83)))
        self._fill_wood_grain_rect(atlas, (int_start, acc_start, slat_start - 1, size), int_rgb, vertical=False, grain_amp=min(amp, 4.5), phase=71.0)

        out_buf = io.BytesIO()
        atlas.save(out_buf, format="PNG", optimize=True)
        return out_buf.getvalue()

    # -------------------------------------------------------------------------
    # 2D Thumbnail Render
    # -------------------------------------------------------------------------
    def _generate_thumbnail(
        self,
        loaded_images: Dict[str, Image.Image],
        thumb_path: Path,
        name: str,
        w_cm: float = 100.0,
        d_cm: float = 80.0,
        h_cm: float = 75.0,
    ):
        """
        Generate a 400x400 luxury presentation thumbnail.
        """
        front_img = loaded_images.get("perspective") or loaded_images.get("front")
        thumb = Image.new("RGBA", (400, 400), (250, 247, 242, 255))

        if front_img:
            front_copy = front_img.copy()
            front_copy.thumbnail((330, 310), Image.Resampling.LANCZOS)
            offset_x = (400 - front_copy.width) // 2
            offset_y = (350 - front_copy.height) // 2
            thumb.paste(front_copy, (offset_x, max(12, offset_y)), front_copy)

        draw = ImageDraw.Draw(thumb)
        draw.rectangle([10, 352, 390, 390], fill=(28, 25, 23, 235))
        dims_txt = f"{int(round(w_cm))}x{int(round(d_cm))}x{int(round(h_cm))}cm"
        draw.text((18, 363), f"DeSpace 3D+AR | {dims_txt} | {name[:20]}", fill=(250, 247, 242, 255))

        thumb.save(thumb_path, format="PNG")
