"""
DeSpace 3D Studio — Cloud AI Image-to-3D Client & GLB Calibration.

Handles optional Fal.ai Trellis / Tripo3D v2 reconstruction, SSRF-hardened
HTTP downloads, 1:1 physical meter scale calibration, and mesh/texture
extraction from calibrated GLB buffers for synchronized USDZ packaging.
"""

import io
import json
import math
import time
import uuid
import base64
import struct
import urllib.request
from urllib.parse import urlparse
from typing import Dict, Any, Tuple, List, Optional
from PIL import Image

from desktop_app.config import Config

MAX_REMOTE_GLB_BYTES = 50 * 1024 * 1024   # 50 MB cap
MAX_REMOTE_IMG_BYTES = 15 * 1024 * 1024   # 15 MB cap


def _safe_http_read(url_or_req, timeout: int = 30, max_bytes: int = MAX_REMOTE_GLB_BYTES, https_only: bool = False) -> bytes:
    """Safely download remote URL with strict scheme check (blocks file:// SSRF) and byte limit."""
    raw_url = url_or_req.full_url if isinstance(url_or_req, urllib.request.Request) else str(url_or_req)
    parsed = urlparse(raw_url)
    allowed_schemes = ("https",) if https_only else ("http", "https")
    if parsed.scheme.lower() not in allowed_schemes:
        raise ValueError(f"Blocked disallowed URL scheme: {parsed.scheme!r}")
    with urllib.request.urlopen(url_or_req, timeout=timeout) as resp:
        data = resp.read(max_bytes + 1)
    if len(data) > max_bytes:
        raise ValueError(f"Remote response exceeded maximum allowed size ({max_bytes} bytes)")
    return data



class CloudAI3DMixin:
    """Mixin providing optional Cloud AI Image-to-3D synthesis and GLB calibration."""

    # -------------------------------------------------------------------------
    # Optional Cloud AI Image-to-3D (Fal.ai Trellis / Tripo3D v2) + Scale Calibration
    # -------------------------------------------------------------------------
    def _try_cloud_ai_3d(
        self,
        loaded_images: Dict[str, Image.Image],
        dim_w: float,
        dim_d: float,
        dim_h: float,
        update_progress: callable,
    ) -> Optional[Tuple[bytes, int, int, str]]:
        """
        Attempt Cloud AI Image-to-3D reconstruction when FAL_API_KEY or TRIPO_API_KEY
        is configured. Calibrates the returned mesh to exact (dim_w, dim_d, dim_h) meters
        and grounds it at Y=0. Returns None to fall back to Parametric PBR v3.0 when
        no key is set or when network/provider fails.
        """
        fal_key = (Config.FAL_API_KEY or "").strip()
        tripo_key = (Config.TRIPO_API_KEY or "").strip()
        if not fal_key and not tripo_key:
            return None

        primary_img = (
            loaded_images.get("front")
            or loaded_images.get("perspective")
            or next(iter(loaded_images.values()), None)
        )
        if primary_img is None:
            return None

        buf = io.BytesIO()
        rgb_preview = primary_img.convert("RGBA")
        rgb_preview.thumbnail((1024, 1024), Image.Resampling.LANCZOS)
        rgb_preview.save(buf, format="PNG")
        png_bytes = buf.getvalue()

        # 1. Fal.ai Trellis Image-to-3D
        if fal_key:
            try:
                update_progress(52, "Đang gửi ảnh lên Cloud AI (Fal.ai Trellis Image-to-3D)...")
                data_uri = "data:image/png;base64," + base64.b64encode(png_bytes).decode("ascii")
                payload = json.dumps(
                    {
                        "image_url": data_uri,
                        "ss_guidance_strength": 7.5,
                        "slat_guidance_strength": 3.0,
                        "mesh_simplify": 0.95,
                        "texture_size": 1024,
                    }
                ).encode("utf-8")
                req = urllib.request.Request(
                    "https://fal.run/fal-ai/trellis",
                    data=payload,
                    headers={
                        "Authorization": f"Key {fal_key}",
                        "Content-Type": "application/json",
                        "User-Agent": "DeSpace-3D-Studio/3.1",
                    },
                    method="POST",
                )
                with urllib.request.urlopen(req, timeout=120) as resp:
                    res_json = json.loads(resp.read().decode("utf-8"))
                mesh_url = (
                    (res_json.get("model_mesh") or {}).get("url")
                    or (res_json.get("mesh") or {}).get("url")
                    or ""
                )
                if mesh_url:
                    update_progress(72, "Đang tải lưới 3D từ Fal.ai & hiệu chuẩn kích thước thực 1:1...")
                    raw_glb = _safe_http_read(mesh_url, timeout=60, max_bytes=MAX_REMOTE_GLB_BYTES, https_only=True)
                    calibrated_glb, v_cnt, f_cnt = self._calibrate_glb_scale(raw_glb, dim_w, dim_d, dim_h)
                    return calibrated_glb, v_cnt, f_cnt, "cloud_fal_trellis"
            except Exception as exc:
                update_progress(58, f"Cloud Fal.ai tạm gián đoạn ({exc}) — chuyển sang chế độ dự phòng...")

        # 2. Tripo3D v2 Image-to-3D
        if tripo_key:
            try:
                update_progress(55, "Đang tải ảnh lên Cloud AI (Tripo3D v2 Image-to-3D)...")
                boundary = f"----DeSpaceTripo{uuid.uuid4().hex}"
                mp_body = (
                    f"--{boundary}\r\n"
                    f'Content-Disposition: form-data; name="file"; filename="product.png"\r\n'
                    f"Content-Type: image/png\r\n\r\n"
                ).encode("utf-8") + png_bytes + f"\r\n--{boundary}--\r\n".encode("utf-8")

                up_req = urllib.request.Request(
                    "https://api.tripo3d.ai/v2/openapi/upload",
                    data=mp_body,
                    headers={
                        "Authorization": f"Bearer {tripo_key}",
                        "Content-Type": f"multipart/form-data; boundary={boundary}",
                    },
                    method="POST",
                )
                with urllib.request.urlopen(up_req, timeout=45) as up_resp:
                    up_json = json.loads(up_resp.read().decode("utf-8"))
                img_token = ((up_json.get("data") or {}).get("image_token")) or ""
                if img_token:
                    task_payload = json.dumps(
                        {
                            "type": "image_to_model",
                            "file": {"type": "png", "file_token": img_token},
                        }
                    ).encode("utf-8")
                    task_req = urllib.request.Request(
                        "https://api.tripo3d.ai/v2/openapi/task",
                        data=task_payload,
                        headers={
                            "Authorization": f"Bearer {tripo_key}",
                            "Content-Type": "application/json",
                        },
                        method="POST",
                    )
                    with urllib.request.urlopen(task_req, timeout=30) as t_resp:
                        t_json = json.loads(t_resp.read().decode("utf-8"))
                    task_id = ((t_json.get("data") or {}).get("task_id")) or ""
                    for _ in range(40):
                        if not task_id:
                            break
                        time.sleep(3)
                        poll_req = urllib.request.Request(
                            f"https://api.tripo3d.ai/v2/openapi/task/{task_id}",
                            headers={"Authorization": f"Bearer {tripo_key}"},
                            method="GET",
                        )
                        with urllib.request.urlopen(poll_req, timeout=20) as p_resp:
                            p_data = (json.loads(p_resp.read().decode("utf-8")).get("data")) or {}
                        status = p_data.get("status", "")
                        if status == "success":
                            out_info = p_data.get("output") or {}
                            glb_url = out_info.get("pbr_model") or out_info.get("model") or ""
                            if glb_url:
                                raw_glb = _safe_http_read(glb_url, timeout=60, max_bytes=MAX_REMOTE_GLB_BYTES, https_only=True)
                                calibrated_glb, v_cnt, f_cnt = self._calibrate_glb_scale(raw_glb, dim_w, dim_d, dim_h)
                                return calibrated_glb, v_cnt, f_cnt, "cloud_tripo3d"
                            break
                        if status in ("failed", "cancelled", "banned", "expired"):
                            break
            except Exception as exc:
                update_progress(59, f"Cloud Tripo3D tạm gián đoạn ({exc}) — chuyển sang Parametric PBR...")

        return None

    @staticmethod
    def _calibrate_glb_scale(
        raw_glb: bytes,
        target_w: float,
        target_d: float,
        target_h: float,
    ) -> Tuple[bytes, int, int]:
        """
        Rescale a unit-normalized glTF 2.0 binary (.glb) from Cloud AI so its world-space
        bounding box matches exact physical meters (target_w x target_h x target_d) and rests at Y=0.
        """
        if len(raw_glb) < 28 or raw_glb[:4] != b"glTF":
            return raw_glb, 0, 0

        json_len, json_type = struct.unpack_from("<I4s", raw_glb, 12)
        if json_type != b"JSON":
            return raw_glb, 0, 0

        gltf = json.loads(raw_glb[20 : 20 + json_len].decode("utf-8"))
        rest_chunks = raw_glb[20 + json_len :]

        accessors = gltf.get("accessors") or []
        meshes = gltf.get("meshes") or []
        min_bounds = [float("inf"), float("inf"), float("inf")]
        max_bounds = [float("-inf"), float("-inf"), float("-inf")]
        total_verts = 0
        total_faces = 0

        for mesh in meshes:
            for prim in mesh.get("primitives") or []:
                attrs = prim.get("attributes") or {}
                pos_idx = attrs.get("POSITION")
                if pos_idx is not None and 0 <= pos_idx < len(accessors):
                    acc = accessors[pos_idx]
                    total_verts += int(acc.get("count") or 0)
                    a_min = acc.get("min")
                    a_max = acc.get("max")
                    if isinstance(a_min, list) and isinstance(a_max, list) and len(a_min) == 3 and len(a_max) == 3:
                        for axis in range(3):
                            min_bounds[axis] = min(min_bounds[axis], float(a_min[axis]))
                            max_bounds[axis] = max(max_bounds[axis], float(a_max[axis]))
                idx_acc = prim.get("indices")
                if idx_acc is not None and 0 <= idx_acc < len(accessors):
                    total_faces += int(accessors[idx_acc].get("count") or 0) // 3

        if all(math.isfinite(v) for v in min_bounds + max_bounds):
            span_x = max(1e-4, max_bounds[0] - min_bounds[0])
            span_y = max(1e-4, max_bounds[1] - min_bounds[1])
            span_z = max(1e-4, max_bounds[2] - min_bounds[2])
            sx = round(target_w / span_x, 6)
            sy = round(target_h / span_y, 6)
            sz = round(target_d / span_z, 6)
            cx = -0.5 * (min_bounds[0] + max_bounds[0]) * sx
            cy = -min_bounds[1] * sy  # Ground bottom cleanly at Y = 0
            cz = -0.5 * (min_bounds[2] + max_bounds[2]) * sz

            nodes = gltf.setdefault("nodes", [])
            scenes = gltf.get("scenes") or []
            scene_idx = int(gltf.get("scene") or 0)
            if scenes and 0 <= scene_idx < len(scenes):
                old_roots = list(scenes[scene_idx].get("nodes") or [])
                if old_roots:
                    cal_node_idx = len(nodes)
                    nodes.append(
                        {
                            "name": "DeSpace_PhysicalScaleRoot",
                            "children": old_roots,
                            "scale": [sx, sy, sz],
                            "translation": [round(cx, 6), round(cy, 6), round(cz, 6)],
                        }
                    )
                    scenes[scene_idx]["nodes"] = [cal_node_idx]

        new_json = json.dumps(gltf, separators=(",", ":")).encode("utf-8")
        pad = (4 - (len(new_json) % 4)) % 4
        if pad:
            new_json += b" " * pad
        total_len = 12 + 8 + len(new_json) + len(rest_chunks)
        out_glb = (
            struct.pack("<4sII", b"glTF", 2, total_len)
            + struct.pack("<I4s", len(new_json), b"JSON")
            + new_json
            + rest_chunks
        )
        return out_glb, total_verts, total_faces

    @staticmethod
    def _extract_mesh_from_glb(
        glb_bytes: bytes, max_triangles: int = 80000
    ) -> Optional[Tuple[List[float], List[float], List[float], List[int], Optional[bytes]]]:
        """
        Extract calibrated triangle mesh geometry and optional embedded PNG texture from a
        glTF 2.0 binary (.glb) buffer so Apple AR Quick Look (.usdz) matches Cloud AI meshes.
        Returns None cleanly for Draco-compressed, oversized, or non-standard GLB assets.
        """
        try:
            if len(glb_bytes) < 28 or glb_bytes[:4] != b"glTF":
                return None
            json_len, json_type = struct.unpack_from("<I4s", glb_bytes, 12)
            if json_type != b"JSON":
                return None
            gltf = json.loads(glb_bytes[20 : 20 + json_len].decode("utf-8"))
            if "KHR_draco_mesh_compression" in (gltf.get("extensionsRequired") or []):
                return None

            bin_offset = 20 + json_len
            if bin_offset + 8 > len(glb_bytes):
                return None
            bin_len, bin_type = struct.unpack_from("<I4s", glb_bytes, bin_offset)
            if bin_type != b"BIN\x00":
                return None
            bin_data = glb_bytes[bin_offset + 8 : bin_offset + 8 + bin_len]

            accessors = gltf.get("accessors") or []
            buffer_views = gltf.get("bufferViews") or []
            meshes = gltf.get("meshes") or []
            nodes = gltf.get("nodes") or []

            # Resolve optional calibration scale/translation from DeSpace_PhysicalScaleRoot
            scale = [1.0, 1.0, 1.0]
            trans = [0.0, 0.0, 0.0]
            for node in nodes:
                if node.get("name") == "DeSpace_PhysicalScaleRoot":
                    s_val = node.get("scale")
                    t_val = node.get("translation")
                    if isinstance(s_val, list) and len(s_val) == 3:
                        scale = [float(x) for x in s_val]
                    if isinstance(t_val, list) and len(t_val) == 3:
                        trans = [float(x) for x in t_val]
                    break

            def read_accessor(acc_idx: int) -> List[Any]:
                acc = accessors[acc_idx]
                bv_idx = acc.get("bufferView")
                if bv_idx is None or bv_idx >= len(buffer_views):
                    return []
                bv = buffer_views[bv_idx]
                base = int(bv.get("byteOffset", 0)) + int(acc.get("byteOffset", 0))
                count = int(acc.get("count", 0))
                comp = int(acc.get("componentType", 0))
                atype = str(acc.get("type", ""))
                comp_map = {5121: ("B", 1), 5123: ("H", 2), 5125: ("I", 4), 5126: ("f", 4)}
                num_map = {"SCALAR": 1, "VEC2": 2, "VEC3": 3, "VEC4": 4}
                if comp not in comp_map or atype not in num_map:
                    return []
                fmt_ch, comp_sz = comp_map[comp]
                n_comp = num_map[atype]
                elem_sz = comp_sz * n_comp
                stride = int(bv.get("byteStride") or elem_sz)
                out: List[Any] = []
                fmt = f"<{n_comp}{fmt_ch}"
                for i in range(count):
                    off = base + i * stride
                    if off + elem_sz > len(bin_data):
                        return []
                    vals = struct.unpack_from(fmt, bin_data, off)
                    out.extend(vals)
                return out

            all_pos: List[float] = []
            all_norm: List[float] = []
            all_uv: List[float] = []
            all_idx: List[int] = []
            vert_base = 0

            for mesh in meshes:
                for prim in mesh.get("primitives") or []:
                    if prim.get("mode", 4) != 4:
                        continue
                    attrs = prim.get("attributes") or {}
                    pos_i = attrs.get("POSITION")
                    if pos_i is None:
                        continue
                    raw_pos = read_accessor(pos_i)
                    v_count = len(raw_pos) // 3
                    if v_count == 0:
                        continue

                    idx_i = prim.get("indices")
                    raw_idx = [int(x) for x in read_accessor(idx_i)] if idx_i is not None else list(range(v_count))
                    if len(raw_idx) % 3 != 0 or (len(all_idx) + len(raw_idx)) // 3 > max_triangles:
                        return None

                    norm_i = attrs.get("NORMAL")
                    raw_norm = read_accessor(norm_i) if norm_i is not None else []
                    if len(raw_norm) != v_count * 3:
                        raw_norm = [0.0, 1.0, 0.0] * v_count

                    uv_i = attrs.get("TEXCOORD_0")
                    raw_uv = read_accessor(uv_i) if uv_i is not None else []
                    if len(raw_uv) != v_count * 2:
                        raw_uv = [0.5, 0.5] * v_count

                    for k in range(v_count):
                        all_pos.append(raw_pos[3 * k] * scale[0] + trans[0])
                        all_pos.append(raw_pos[3 * k + 1] * scale[1] + trans[1])
                        all_pos.append(raw_pos[3 * k + 2] * scale[2] + trans[2])
                    all_norm.extend(float(x) for x in raw_norm)
                    all_uv.extend(float(x) for x in raw_uv)
                    all_idx.extend(vert_base + int(i) for i in raw_idx)
                    vert_base += v_count

            if not all_pos or not all_idx:
                return None

            tex_png: Optional[bytes] = None
            images = gltf.get("images") or []
            if images:
                img0 = images[0]
                bv_i = img0.get("bufferView")
                if bv_i is not None and 0 <= bv_i < len(buffer_views):
                    bv = buffer_views[bv_i]
                    off = int(bv.get("byteOffset", 0))
                    length = int(bv.get("byteLength", 0))
                    raw_img = bin_data[off : off + length]
                    if raw_img[:8] == b"\x89PNG\r\n\x1a\n":
                        tex_png = raw_img
                    elif raw_img:
                        im = Image.open(io.BytesIO(raw_img)).convert("RGBA")
                        buf = io.BytesIO()
                        im.save(buf, format="PNG")
                        tex_png = buf.getvalue()

            return all_pos, all_norm, all_uv, all_idx, tex_png
        except Exception:
            return None
