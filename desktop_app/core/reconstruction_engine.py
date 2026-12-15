"""
DeSpace 3D Studio — Hybrid Multi-Material PBR & Cloud AI Image-to-3D Engine v4.0.

Constructs studio-grade multi-material PBR 3D models (.glb binary + Apple AR Quick Look .usdz)
from 1–5 product photos, catalog blueprints, and exact physical dimensions, combining:
- Photo-faithful Architectural Blueprint Registry (product_blueprints.py)
- High-Detail Multi-Material Furniture Architecture & Articulation (geometry_builders.py, mesh_primitives.py)
- 2D Seamless Procedural Wood / Fabric / Metal / Glass / Mirror PBR + Normal Maps (pbr_materials.py)
- Optional Cloud AI Image-to-3D (cloud_ai_3d.py) with 1:1 physical meter calibration
- Khronos glTF 2.0 multi-material binary (.glb) and Apple 64-byte aligned (.usdz) packers (exporters_3d.py)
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
from desktop_app.core.pbr_materials import build_material_library, infer_generic_material_spec
from desktop_app.core.product_blueprints import get_sku_blueprint


class ReconstructionEngine(CloudAI3DMixin, FurnitureGeometryMixin, Exporters3DMixin):
    """
    3D Reconstruction Engine specialized for luxury architectural furniture products.
    Generates both WebGL/Android multi-material PBR (.glb) and Apple iOS AR Quick Look (.usdz) assets.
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

        update_progress(5, f"Khởi động tiến trình tái tạo 3D PBR v4.0 cho SKU: {sku}...")

        # 1. Image Ingestion & Multi-Angle Alignment
        update_progress(15, "Đang nạp và phân tích màu sắc từ bộ ảnh sản phẩm...")
        loaded_images = self._load_angle_images(angles)

        # 2. Resolve Blueprint & Furniture Archetype
        bp = get_sku_blueprint(sku)
        archetype = bp["archetype"] if (bp and bp.get("archetype")) else self._resolve_archetype(category, name, description)

        # 3. Synthesize Multi-Material 2D PBR Library (BaseColor + Normal Maps + Glass/Mirror/Metal)
        update_progress(35, "Đang tổng hợp vật liệu PBR đa lớp (vân gỗ 2D, Normal Map, kính/gương/kim loại)...")
        mat_spec = dict(bp["materials"]) if (bp and bp.get("materials")) else infer_generic_material_spec(name, archetype)
        materials_lib = build_material_library(mat_spec, loaded_images=loaded_images, tex_size=512)

        # 4. High-Detail Multi-Material Articulated Architecture + Optional Cloud AI 3D
        dim_w = max(0.10, float(dimensions.get("width") or 100.0) / 100.0)   # meters
        dim_d = max(0.10, float(dimensions.get("depth") or 80.0) / 100.0)
        dim_h = max(0.10, float(dimensions.get("height") or 75.0) / 100.0)

        parts = self._build_articulated_parts(
            category,
            name,
            dim_w,
            dim_d,
            dim_h,
            description=description,
            sku=sku,
        )
        positions, normals, uvs, indices = self._flatten_parts(parts)
        interactive_count = sum(1 for pt in parts if pt.get("interactive"))
        engine_mode = "parametric_pbr_v4_articulated" if interactive_count > 0 else "parametric_pbr_v4"

        used_cloud_ai = False
        usdz_cloud_payload = None
        cloud_res = self._try_cloud_ai_3d(loaded_images, dim_w, dim_d, dim_h, update_progress)
        if cloud_res is not None:
            used_cloud_ai = True
            glb_bytes, vertex_count, face_count, engine_mode = cloud_res
            extracted = self._extract_mesh_from_glb(glb_bytes)
            if extracted is not None:
                c_pos, c_norm, c_uv, c_idx, c_tex = extracted
                fallback_tex = c_tex or materials_lib["wood_primary"]["baseColorPng"]
                usdz_cloud_payload = (c_pos, c_norm, c_uv, c_idx, fallback_tex)
        else:
            update_progress(
                60,
                f"Đang dựng chi tiết hình học beveled & {interactive_count} khớp đóng/mở 3D ({archetype})..."
                if interactive_count > 0
                else f"Đang dựng lưới hình học PBR chi tiết ({archetype}) theo kích thước thực...",
            )
            # 5. GLTF 2.0 Multi-Material Binary (.glb) Packaging
            update_progress(78, "Đang đóng gói tệp nhị phân Khronos glTF 2.0 đa vật liệu (.GLB)...")
            glb_bytes = self._pack_glb_articulated(parts, None, name, materials_lib=materials_lib)
            vertex_count = len(positions) // 3
            face_count = len(indices) // 3

        safe_sku = "".join(c for c in sku if c.isalnum() or c in ("-", "_")).strip() or f"PROD-{product_id}"
        glb_filename = f"{safe_sku}.glb"
        glb_path = self.output_dir / glb_filename
        with open(glb_path, "wb") as f:
            f.write(glb_bytes)

        # 6. Apple AR Quick Look (.usdz) Multi-Material 64-Byte Aligned Packaging
        update_progress(88, "Đang đóng gói tệp Apple AR Quick Look đa vật liệu (.USDZ 64-byte aligned)...")
        if used_cloud_ai and usdz_cloud_payload is not None:
            usdz_bytes = self._pack_usdz(*usdz_cloud_payload, safe_sku)
        else:
            usdz_bytes = self._pack_usdz_multi(parts, materials_lib, safe_sku)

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
                                headers={"User-Agent": "DeSpace-3D-Studio-Desktop/4.0"}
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

    # -------------------------------------------------------------------------
    # Legacy Single-Atlas PBR Texture Synthesizer (Preserved for TC-PY05 & TC-PY19)
    # -------------------------------------------------------------------------
    def _synthesize_pbr_texture(
        self, loaded_images: Dict[str, Image.Image], name: str, category: str
    ) -> bytes:
        """Synthesize a high-resolution 2D wood/fabric BaseColor PNG calibrated to product name & photos."""
        mat_spec = infer_generic_material_spec(name, category.lower())
        mats = build_material_library(mat_spec, loaded_images=loaded_images, tex_size=512)
        return mats["wood_primary"]["baseColorPng"]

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
        """Generate a 400x400 luxury presentation thumbnail."""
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
