"""
DeSpace 3D Studio v4.0 — Multi-Material Khronos glTF 2.0 (.glb) & Apple AR Quick Look (.usdz) Exporters.

Packs single-mesh and articulated multi-material scenes into spec-compliant
GLB 2.0 binaries (with BaseColor + Normal Maps, transparent BLEND glass,
metallic chrome/black/mirror materials, and OpenAll keyframe animations) and
64-byte aligned uncompressed multi-material USDZ packages for iOS Quick Look.
"""

import json
import math
import struct
import zlib
from typing import Dict, Any, Tuple, List, Optional


class Exporters3DMixin:
    """Mixin providing binary multi-material .glb (glTF 2.0) and Apple 64-byte aligned .usdz exporters."""

    # -------------------------------------------------------------------------
    # Multi-Material Articulated GLTF 2.0 Binary (.glb) Packing + OpenAll Animation
    # -------------------------------------------------------------------------
    def _pack_glb_articulated(
        self,
        parts: List[Dict[str, Any]],
        texture_bytes: Optional[bytes],
        product_name: str,
        materials_lib: Optional[Dict[str, Dict[str, Any]]] = None,
    ) -> bytes:
        """
        Pack multi-node, multi-material Khronos glTF 2.0 binary (.glb) where each movable
        door/drawer has its own hinged/sliding node, `extras.despaceInteractive` metadata,
        per-material PBR primitives (wood + normal maps, chrome, matte steel, glass, mirror,
        quilted fabric), and a synchronized `DeSpace_OpenAll` glTF animation clip.
        """
        def pad4(b: bytes, fill: bytes = b"\x00") -> bytes:
            rem = len(b) % 4
            return b if rem == 0 else b + fill * (4 - rem)

        bin_chunks: List[bytes] = []
        buffer_views: List[Dict[str, Any]] = []
        accessors: List[Dict[str, Any]] = []
        meshes: List[Dict[str, Any]] = []
        nodes: List[Dict[str, Any]] = [{"name": "DeSpace_ProductRoot", "children": []}]
        current_offset = 0

        def append_view(raw_bytes: bytes, target: Optional[int] = None) -> Tuple[int, int]:
            nonlocal current_offset
            padded = pad4(raw_bytes)
            bv_idx = len(buffer_views)
            bv: Dict[str, Any] = {"buffer": 0, "byteOffset": current_offset, "byteLength": len(raw_bytes)}
            if target is not None:
                bv["target"] = target
            buffer_views.append(bv)
            bin_chunks.append(padded)
            current_offset += len(padded)
            return bv_idx, len(raw_bytes)

        # Deduplicated PNG image & texture registry
        images: List[Dict[str, Any]] = []
        textures: List[Dict[str, Any]] = []
        png_to_tex_idx: Dict[bytes, int] = {}

        def register_png_texture(png_bytes: bytes) -> int:
            existing = png_to_tex_idx.get(png_bytes)
            if existing is not None:
                return existing
            bv_i, _ = append_view(png_bytes)
            img_i = len(images)
            images.append({"bufferView": bv_i, "mimeType": "image/png"})
            tex_i = len(textures)
            textures.append({"sampler": 0, "source": img_i})
            png_to_tex_idx[png_bytes] = tex_i
            return tex_i

        # Lazy material registry: only embed materials actually used by geometry!
        materials: List[Dict[str, Any]] = []
        mat_key_to_idx: Dict[str, int] = {}

        def ensure_material(mat_key: str) -> int:
            if mat_key in mat_key_to_idx:
                return mat_key_to_idx[mat_key]

            if materials_lib and mat_key in materials_lib:
                mdef = materials_lib[mat_key]
                pbr: Dict[str, Any] = {
                    "metallicFactor": float(mdef.get("metallicFactor", 0.04)),
                    "roughnessFactor": float(mdef.get("roughnessFactor", 0.52)),
                }
                if mdef.get("baseColorPng"):
                    pbr["baseColorTexture"] = {"index": register_png_texture(mdef["baseColorPng"])}
                if mdef.get("baseColorFactor"):
                    pbr["baseColorFactor"] = list(mdef["baseColorFactor"])

                mat_obj: Dict[str, Any] = {
                    "name": mdef.get("name", f"M_{mat_key}"),
                    "pbrMetallicRoughness": pbr,
                    "doubleSided": bool(mdef.get("doubleSided", False)),
                }
                if mdef.get("normalPng"):
                    mat_obj["normalTexture"] = {
                        "index": register_png_texture(mdef["normalPng"]),
                        "scale": float(mdef.get("normalScale", 0.35)),
                    }
                if mdef.get("alphaMode"):
                    mat_obj["alphaMode"] = mdef["alphaMode"]
            else:
                # Legacy single-atlas fallback material
                pbr_legacy: Dict[str, Any] = {"metallicFactor": 0.08, "roughnessFactor": 0.48}
                if texture_bytes:
                    pbr_legacy["baseColorTexture"] = {"index": register_png_texture(texture_bytes)}
                mat_obj = {
                    "name": "M_DeSpace_Luxury_PBR",
                    "pbrMetallicRoughness": pbr_legacy,
                    "doubleSided": False,
                }

            idx_m = len(materials)
            materials.append(mat_obj)
            mat_key_to_idx[mat_key] = idx_m
            return idx_m

        def build_primitive(buf: Dict[str, List], mat_key: str) -> Optional[Dict[str, Any]]:
            pos = buf.get("positions") or []
            norm = buf.get("normals") or []
            uv_arr = buf.get("uvs") or []
            idx_arr = buf.get("indices") or []
            if not pos or not idx_arr:
                return None

            pos_bv, _ = append_view(struct.pack(f"<{len(pos)}f", *pos), 34962)
            norm_bv, _ = append_view(struct.pack(f"<{len(norm)}f", *norm), 34962)
            uv_bv, _ = append_view(struct.pack(f"<{len(uv_arr)}f", *uv_arr), 34962)

            use_u32 = max(idx_arr) > 65535
            idx_fmt = f"<{len(idx_arr)}I" if use_u32 else f"<{len(idx_arr)}H"
            idx_comp = 5125 if use_u32 else 5123
            idx_bv, _ = append_view(struct.pack(idx_fmt, *idx_arr), 34963)

            min_pos = [
                min(pos[i] for i in range(0, len(pos), 3)),
                min(pos[i + 1] for i in range(0, len(pos), 3)),
                min(pos[i + 2] for i in range(0, len(pos), 3)),
            ]
            max_pos = [
                max(pos[i] for i in range(0, len(pos), 3)),
                max(pos[i + 1] for i in range(0, len(pos), 3)),
                max(pos[i + 2] for i in range(0, len(pos), 3)),
            ]

            acc_pos = len(accessors)
            accessors.append({"bufferView": pos_bv, "byteOffset": 0, "componentType": 5126, "count": len(pos) // 3, "type": "VEC3", "min": min_pos, "max": max_pos})
            acc_norm = len(accessors)
            accessors.append({"bufferView": norm_bv, "byteOffset": 0, "componentType": 5126, "count": len(norm) // 3, "type": "VEC3"})
            acc_uv = len(accessors)
            accessors.append({"bufferView": uv_bv, "byteOffset": 0, "componentType": 5126, "count": len(uv_arr) // 2, "type": "VEC2"})
            acc_idx = len(accessors)
            accessors.append({"bufferView": idx_bv, "byteOffset": 0, "componentType": idx_comp, "count": len(idx_arr), "type": "SCALAR"})

            return {
                "attributes": {"POSITION": acc_pos, "NORMAL": acc_norm, "TEXCOORD_0": acc_uv},
                "indices": acc_idx,
                "material": ensure_material(mat_key),
                "mode": 4,
            }

        anim_channels: List[Dict[str, Any]] = []
        anim_samplers: List[Dict[str, Any]] = []
        interactive_nodes: List[Tuple[int, Dict[str, Any]]] = []

        for part in parts:
            submeshes = part.get("submeshes") or {}
            primitives: List[Dict[str, Any]] = []
            if submeshes:
                # Emit opaque materials first, alpha BLEND glass last for optimal draw ordering
                ordered_keys = sorted(
                    submeshes.keys(),
                    key=lambda k: 1 if (materials_lib and (materials_lib.get(k) or {}).get("alphaMode") == "BLEND") else 0,
                )
                for mk in ordered_keys:
                    prim = build_primitive(submeshes[mk], mk)
                    if prim is not None:
                        primitives.append(prim)
            else:
                prim = build_primitive(part, "legacy_default")
                if prim is not None:
                    primitives.append(prim)

            if not primitives:
                continue

            mesh_idx = len(meshes)
            meshes.append({"name": f"Mesh_{part['name']}", "primitives": primitives})

            node_idx = len(nodes)
            node_obj: Dict[str, Any] = {"name": part["name"], "mesh": mesh_idx}
            px, py, pz = part["pivot"]
            if abs(px) > 1e-6 or abs(py) > 1e-6 or abs(pz) > 1e-6:
                node_obj["translation"] = [round(px, 6), round(py, 6), round(pz, 6)]
            if part.get("interactive"):
                meta = dict(part["interactive"])
                meta["baseTranslation"] = [round(px, 6), round(py, 6), round(pz, 6)]
                node_obj["extras"] = meta
                interactive_nodes.append((node_idx, meta))

            nodes.append(node_obj)
            nodes[0]["children"].append(node_idx)

        # Build shared OpenAll animation track (0s -> 1.2s) if any movable part exists
        animations: List[Dict[str, Any]] = []
        if interactive_nodes:
            times = [0.0, 1.2]
            t_bv, _ = append_view(struct.pack("<2f", *times))
            acc_time = len(accessors)
            accessors.append({"bufferView": t_bv, "byteOffset": 0, "componentType": 5126, "count": 2, "type": "SCALAR", "min": [0.0], "max": [1.2]})

            for n_idx, meta in interactive_nodes:
                kind = meta.get("type")
                val = float(meta.get("openValue") or 0.0)
                if kind == "hinge_door":
                    half = val * 0.5
                    quats = [0.0, 0.0, 0.0, 1.0, 0.0, math.sin(half), 0.0, math.cos(half)]
                    out_bv, _ = append_view(struct.pack("<8f", *quats))
                    acc_out = len(accessors)
                    accessors.append({"bufferView": out_bv, "byteOffset": 0, "componentType": 5126, "count": 2, "type": "VEC4"})
                    s_idx = len(anim_samplers)
                    anim_samplers.append({"input": acc_time, "output": acc_out, "interpolation": "LINEAR"})
                    anim_channels.append({"sampler": s_idx, "target": {"node": n_idx, "path": "rotation"}})
                else:
                    bx, by, bz = meta["baseTranslation"]
                    axis = meta.get("axis", "z")
                    ox = bx + (val if axis == "x" else 0.0)
                    oy = by + (val if axis == "y" else 0.0)
                    oz = bz + (val if axis == "z" else 0.0)
                    trans = [bx, by, bz, ox, oy, oz]
                    out_bv, _ = append_view(struct.pack("<6f", *trans))
                    acc_out = len(accessors)
                    accessors.append({"bufferView": out_bv, "byteOffset": 0, "componentType": 5126, "count": 2, "type": "VEC3"})
                    s_idx = len(anim_samplers)
                    anim_samplers.append({"input": acc_time, "output": acc_out, "interpolation": "LINEAR"})
                    anim_channels.append({"sampler": s_idx, "target": {"node": n_idx, "path": "translation"}})

            animations.append({"name": "DeSpace_OpenAll", "channels": anim_channels, "samplers": anim_samplers})

        bin_chunk = b"".join(bin_chunks)

        gltf: Dict[str, Any] = {
            "asset": {
                "generator": "DeSpace 3D Studio Desktop v4.0 Multi-PBR Articulated",
                "version": "2.0",
            },
            "scene": 0,
            "scenes": [{"nodes": [0]}],
            "nodes": nodes,
            "meshes": meshes,
            "materials": materials,
            "accessors": accessors,
            "bufferViews": buffer_views,
            "buffers": [{"byteLength": len(bin_chunk)}],
        }
        if textures:
            gltf["textures"] = textures
            gltf["images"] = images
            gltf["samplers"] = [
                {
                    "magFilter": 9729,
                    "minFilter": 9987,  # LINEAR_MIPMAP_LINEAR for sharp wood grain at grazing angles!
                    "wrapS": 10497,
                    "wrapT": 10497,
                }
            ]
        if animations:
            gltf["animations"] = animations

        json_bytes = json.dumps(gltf, separators=(",", ":")).encode("utf-8")
        json_padded = pad4(json_bytes, fill=b" ")

        total_len = 12 + 8 + len(json_padded) + 8 + len(bin_chunk)
        header = struct.pack("<4sII", b"glTF", 2, total_len)
        chunk0_header = struct.pack("<I4s", len(json_padded), b"JSON")
        chunk1_header = struct.pack("<I4s", len(bin_chunk), b"BIN\x00")
        return header + chunk0_header + json_padded + chunk1_header + bin_chunk

    def _pack_glb(
        self,
        positions: List[float],
        normals: List[float],
        uvs: List[float],
        indices: List[int],
        texture_bytes: bytes,
        product_name: str,
    ) -> bytes:
        """Single-mesh GLB packer preserved for backwards compatibility."""
        part = self._new_part(product_name)
        part["positions"] = positions
        part["normals"] = normals
        part["uvs"] = uvs
        part["indices"] = indices
        return self._pack_glb_articulated([part], texture_bytes, product_name)

    @staticmethod
    def _flatten_parts_by_material(parts: List[Dict[str, Any]]) -> Dict[str, Dict[str, List]]:
        """Merge articulated multi-material parts grouped by material key into world-space buffers."""
        grouped: Dict[str, Dict[str, List]] = {}
        for part in parts:
            px, py, pz = part["pivot"]
            submeshes = part.get("submeshes") or {}
            items = list(submeshes.items()) if submeshes else [("wood_primary", part)]
            for mat_key, buf in items:
                p = buf.get("positions") or []
                idx = buf.get("indices") or []
                if not p or not idx:
                    continue
                dst = grouped.setdefault(mat_key, {"positions": [], "normals": [], "uvs": [], "indices": []})
                v_offset = len(dst["positions"]) // 3
                for i in range(0, len(p), 3):
                    dst["positions"].extend((p[i] + px, p[i + 1] + py, p[i + 2] + pz))
                dst["normals"].extend(buf.get("normals") or [])
                dst["uvs"].extend(buf.get("uvs") or [])
                dst["indices"].extend(iv + v_offset for iv in idx)
        return grouped

    # -------------------------------------------------------------------------
    # Apple AR Quick Look (.usdz) Multi-Material 64-Byte Aligned Packaging
    # -------------------------------------------------------------------------
    @staticmethod
    def _flatten_parts_by_material(parts: List[Dict[str, Any]]) -> Dict[str, Dict[str, List]]:
        """Group world-space triangles by material key for multi-material USDZ export."""
        grouped: Dict[str, Dict[str, List]] = {}
        for part in parts:
            px, py, pz = part["pivot"]
            submeshes = part.get("submeshes") or {}
            items = list(submeshes.items()) if submeshes else [("wood_primary", part)]
            for mk, buf in items:
                p = buf.get("positions") or []
                idx = buf.get("indices") or []
                if not p or not idx:
                    continue
                dst = grouped.setdefault(mk, {"positions": [], "normals": [], "uvs": [], "indices": []})
                v_offset = len(dst["positions"]) // 3
                for i in range(0, len(p), 3):
                    dst["positions"].extend((p[i] + px, p[i + 1] + py, p[i + 2] + pz))
                dst["normals"].extend(buf.get("normals") or [])
                dst["uvs"].extend(buf.get("uvs") or [])
                dst["indices"].extend(idx_val + v_offset for idx_val in idx)
        return grouped

    def _pack_usdz_multi(
        self,
        parts: List[Dict[str, Any]],
        materials_lib: Dict[str, Dict[str, Any]],
        safe_sku: str,
    ) -> bytes:
        """
        Build a native Apple AR Quick Look multi-material .usdz archive (uncompressed ZIP
        with strict 64-byte payload alignment) containing per-material Mesh prims & UsdPreviewSurface
        shaders (wood diffuse textures, glass opacity, metallic hardware & mirrors).
        """
        by_mat = self._flatten_parts_by_material(parts)
        if not by_mat:
            return b""

        tex_entries: List[Tuple[str, bytes]] = []
        png_to_path: Dict[bytes, str] = {}

        def reg_usdz_tex(png_bytes: bytes) -> str:
            existing = png_to_path.get(png_bytes)
            if existing is not None:
                return existing
            rel = f"0/tex_{len(tex_entries)}.png"
            tex_entries.append((rel, png_bytes))
            png_to_path[png_bytes] = rel
            return rel

        mesh_blocks: List[str] = []
        mat_blocks: List[str] = []

        for idx_m, (mat_key, buf) in enumerate(by_mat.items()):
            pos = buf["positions"]
            norm = buf["normals"]
            uv_arr = buf["uvs"]
            indices = buf["indices"]
            if not pos or not indices:
                continue

            safe_id = f"M_{idx_m}_{''.join(c for c in mat_key if c.isalnum() or c == '_')}"
            mdef = materials_lib.get(mat_key, {})
            metallic = float(mdef.get("metallicFactor", 0.04))
            roughness = float(mdef.get("roughnessFactor", 0.50))
            bcf = mdef.get("baseColorFactor") or [0.75, 0.65, 0.55, 1.0]
            opacity = float(bcf[3]) if len(bcf) >= 4 else 1.0
            double_sided = 1 if mdef.get("doubleSided") else 0

            tri_count = len(indices) // 3
            counts_str = ", ".join(["3"] * tri_count)
            indices_str = ", ".join(str(i) for i in indices)
            pts_str = ", ".join(f"({pos[i]:.5f}, {pos[i+1]:.5f}, {pos[i+2]:.5f})" for i in range(0, len(pos), 3))
            norms_str = ", ".join(f"({norm[i]:.4f}, {norm[i+1]:.4f}, {norm[i+2]:.4f})" for i in range(0, len(norm), 3))
            uvs_str = ", ".join(f"({uv_arr[i]:.5f}, {1.0 - uv_arr[i+1]:.5f})" for i in range(0, len(uv_arr), 2))

            min_x = min(pos[i] for i in range(0, len(pos), 3))
            min_y = min(pos[i + 1] for i in range(0, len(pos), 3))
            min_z = min(pos[i + 2] for i in range(0, len(pos), 3))
            max_x = max(pos[i] for i in range(0, len(pos), 3))
            max_y = max(pos[i + 1] for i in range(0, len(pos), 3))
            max_z = max(pos[i + 2] for i in range(0, len(pos), 3))

            mesh_blocks.append(f'''    def Mesh "Mesh_{safe_id}" (
        prepend apiSchemas = ["MaterialBindingAPI"]
    )
    {{
        uniform token subdivisionScheme = "none"
        uniform bool doubleSided = {double_sided}
        float3[] extent = [({min_x:.5f}, {min_y:.5f}, {min_z:.5f}), ({max_x:.5f}, {max_y:.5f}, {max_z:.5f})]
        int[] faceVertexCounts = [{counts_str}]
        int[] faceVertexIndices = [{indices_str}]
        point3f[] points = [{pts_str}]
        normal3f[] normals = [{norms_str}] (
            interpolation = "vertex"
        )
        texCoord2f[] primvars:st = [{uvs_str}] (
            interpolation = "vertex"
        )
        rel material:binding = </Root/Materials/{safe_id}>
    }}''')

            if mdef.get("baseColorPng"):
                tex_rel = reg_usdz_tex(mdef["baseColorPng"])
                mat_blocks.append(f'''        def Material "{safe_id}"
        {{
            token outputs:surface.connect = </Root/Materials/{safe_id}/PBRShader.outputs:surface>

            def Shader "PBRShader"
            {{
                uniform token info:id = "UsdPreviewSurface"
                color3f inputs:diffuseColor.connect = </Root/Materials/{safe_id}/DiffuseTexture.outputs:rgb>
                float inputs:metallic = {metallic:.3f}
                float inputs:roughness = {roughness:.3f}
                float inputs:opacity = {opacity:.3f}
                token outputs:surface
            }}

            def Shader "PrimvarReader"
            {{
                uniform token info:id = "UsdPrimvarReader_float2"
                string inputs:varname = "st"
                float2 outputs:result
            }}

            def Shader "DiffuseTexture"
            {{
                uniform token info:id = "UsdUVTexture"
                asset inputs:file = @{tex_rel}@
                float2 inputs:st.connect = </Root/Materials/{safe_id}/PrimvarReader.outputs:result>
                token inputs:wrapS = "repeat"
                token inputs:wrapT = "repeat"
                float3 outputs:rgb
            }}
        }}''')
            else:
                mat_blocks.append(f'''        def Material "{safe_id}"
        {{
            token outputs:surface.connect = </Root/Materials/{safe_id}/PBRShader.outputs:surface>

            def Shader "PBRShader"
            {{
                uniform token info:id = "UsdPreviewSurface"
                color3f inputs:diffuseColor = ({bcf[0]:.4f}, {bcf[1]:.4f}, {bcf[2]:.4f})
                float inputs:metallic = {metallic:.3f}
                float inputs:roughness = {roughness:.3f}
                float inputs:opacity = {opacity:.3f}
                token outputs:surface
            }}
        }}''')

        usda = f'''#usda 1.0
(
    defaultPrim = "Root"
    metersPerUnit = 1
    upAxis = "Y"
)

def Xform "Root"
{{
{chr(10).join(mesh_blocks)}

    def Scope "Materials"
    {{
{chr(10).join(mat_blocks)}
    }}
}}
'''
        entries: List[Tuple[str, bytes]] = [("model.usda", usda.encode("utf-8"))]
        entries.extend(tex_entries)
        return self._create_aligned_zip(entries)

    def _pack_usdz(
        self,
        positions: List[float],
        normals: List[float],
        uvs: List[float],
        indices: List[int],
        texture_bytes: bytes,
        safe_sku: str,
    ) -> bytes:
        """
        Single-material Apple AR Quick Look .usdz archive preserved for Cloud AI extraction
        and backwards compatibility with existing callers/tests.
        """
        tri_count = len(indices) // 3
        counts_str = ", ".join(["3"] * tri_count)
        indices_str = ", ".join(str(i) for i in indices)

        pts_list = [
            f"({positions[i]:.5f}, {positions[i+1]:.5f}, {positions[i+2]:.5f})"
            for i in range(0, len(positions), 3)
        ]
        norms_list = [
            f"({normals[i]:.4f}, {normals[i+1]:.4f}, {normals[i+2]:.4f})"
            for i in range(0, len(normals), 3)
        ]
        uvs_list = [
            f"({uvs[i]:.5f}, {1.0 - uvs[i+1]:.5f})"
            for i in range(0, len(uvs), 2)
        ]

        min_x = min(positions[i] for i in range(0, len(positions), 3))
        min_y = min(positions[i + 1] for i in range(0, len(positions), 3))
        min_z = min(positions[i + 2] for i in range(0, len(positions), 3))
        max_x = max(positions[i] for i in range(0, len(positions), 3))
        max_y = max(positions[i + 1] for i in range(0, len(positions), 3))
        max_z = max(positions[i + 2] for i in range(0, len(positions), 3))

        usda = f'''#usda 1.0
(
    defaultPrim = "Root"
    metersPerUnit = 1
    upAxis = "Y"
)

def Xform "Root"
{{
    def Mesh "ProductMesh" (
        prepend apiSchemas = ["MaterialBindingAPI"]
    )
    {{
        uniform token subdivisionScheme = "none"
        uniform bool doubleSided = 0
        float3[] extent = [({min_x:.5f}, {min_y:.5f}, {min_z:.5f}), ({max_x:.5f}, {max_y:.5f}, {max_z:.5f})]
        int[] faceVertexCounts = [{counts_str}]
        int[] faceVertexIndices = [{indices_str}]
        point3f[] points = [{", ".join(pts_list)}]
        normal3f[] normals = [{", ".join(norms_list)}] (
            interpolation = "vertex"
        )
        texCoord2f[] primvars:st = [{", ".join(uvs_list)}] (
            interpolation = "vertex"
        )
        rel material:binding = </Root/Materials/PBRMaterial>
    }}

    def Scope "Materials"
    {{
        def Material "PBRMaterial"
        {{
            token outputs:surface.connect = </Root/Materials/PBRMaterial/PBRShader.outputs:surface>

            def Shader "PBRShader"
            {{
                uniform token info:id = "UsdPreviewSurface"
                color3f inputs:diffuseColor.connect = </Root/Materials/PBRMaterial/DiffuseTexture.outputs:rgb>
                float inputs:metallic = 0.08
                float inputs:roughness = 0.48
                token outputs:surface
            }}

            def Shader "PrimvarReader"
            {{
                uniform token info:id = "UsdPrimvarReader_float2"
                string inputs:varname = "st"
                float2 outputs:result
            }}

            def Shader "DiffuseTexture"
            {{
                uniform token info:id = "UsdUVTexture"
                asset inputs:file = @0/tex_0.png@
                float2 inputs:st.connect = </Root/Materials/PBRMaterial/PrimvarReader.outputs:result>
                token inputs:wrapS = "repeat"
                token inputs:wrapT = "repeat"
                float3 outputs:rgb
            }}
        }}
    }}
}}
'''
        entries = [
            ("model.usda", usda.encode("utf-8")),
            ("0/tex_0.png", texture_bytes),
        ]
        return self._create_aligned_zip(entries)

    @staticmethod
    def _create_aligned_zip(entries: List[Tuple[str, bytes]]) -> bytes:
        """
        Pack uncompressed ZIP entries with strict 64-byte payload alignment required by iOS ARKit.
        """
        out = bytearray()
        central_dir = bytearray()

        for filename, data in entries:
            fname_bytes = filename.encode("utf-8")
            local_header_offset = len(out)
            base_header_end = local_header_offset + 30 + len(fname_bytes)

            pad = (64 - (base_header_end % 64)) % 64
            if 0 < pad < 4:
                pad += 64

            extra = struct.pack("<HH", 0x1986, pad - 4) + (b"\x00" * (pad - 4)) if pad >= 4 else b""
            crc = zlib.crc32(data) & 0xFFFFFFFF
            size = len(data)

            local_header = struct.pack(
                "<4sHHHHHIIIHH",
                b"PK\x03\x04",
                20,
                0,
                0,
                0,
                0,
                crc,
                size,
                size,
                len(fname_bytes),
                len(extra),
            )
            out.extend(local_header)
            out.extend(fname_bytes)
            out.extend(extra)
            if len(out) % 64 != 0:
                raise ValueError(f"USDZ alignment error at {filename}: {len(out)}")
            out.extend(data)

            cd_header = struct.pack(
                "<4sHHHHHHIIIHHHHHII",
                b"PK\x01\x02",
                20,
                20,
                0,
                0,
                0,
                0,
                crc,
                size,
                size,
                len(fname_bytes),
                0,
                0,
                0,
                0,
                0,
                local_header_offset,
            )
            central_dir.extend(cd_header)
            central_dir.extend(fname_bytes)

        cd_offset = len(out)
        cd_size = len(central_dir)
        out.extend(central_dir)

        eocd = struct.pack(
            "<4sHHHHIIH",
            b"PK\x05\x06",
            0,
            0,
            len(entries),
            len(entries),
            cd_size,
            cd_offset,
            0,
        )
        out.extend(eocd)
        return bytes(out)
