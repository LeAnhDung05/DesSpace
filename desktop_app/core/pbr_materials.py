"""
DeSpace 3D Studio v4.0 — Physically-Based (PBR) Material & 2D Procedural Texture Engine.

Generates seamless tileable 2D wood cathedral/linear grain, weathered oak, distressed
plank, painted ash, quilted charcoal fabric, basketweave wood, AND matching Tangent-Space
Normal Maps! Uses fast vectorized NumPy when available, with a zero-dependency pure-Pillow
fallback so CI and lightweight environments work identically without extra packages.
"""

import io
import math
import re
from typing import Dict, Any, Tuple, Optional, List
from PIL import Image, ImageDraw

try:
    import numpy as np  # type: ignore
except ImportError:
    np = None  # Pure-PIL fallback


# -----------------------------------------------------------------------------
# Curated Architectural Material Finish Library (Calibrated to Product Photos)
# -----------------------------------------------------------------------------
WOOD_PRESETS: Dict[str, Dict[str, Any]] = {
    "linear_walnut": {
        "base": (110, 76, 52),
        "dark": (66, 43, 28),
        "light": (136, 98, 70),
        "roughness": 0.56,
        "ring_freq": 4.6,
        "cathedral": 0.48,
        "pores": 0.36,
    },
    "columbia_walnut": {
        "base": (106, 66, 40),
        "dark": (60, 35, 20),
        "light": (134, 86, 54),
        "roughness": 0.50,
        "ring_freq": 4.8,
        "cathedral": 0.72,
        "pores": 0.32,
    },
    "red_walnut": {
        "base": (106, 56, 30),
        "dark": (66, 32, 16),
        "light": (132, 74, 42),
        "roughness": 0.46,
        "ring_freq": 5.0,
        "cathedral": 0.65,
        "pores": 0.28,
    },
    "dark_wenge": {
        "base": (52, 39, 34),
        "dark": (30, 22, 18),
        "light": (70, 54, 47),
        "roughness": 0.56,
        "ring_freq": 6.0,
        "cathedral": 0.36,
        "pores": 0.38,
    },
    "dark_wenge_h": {
        "base": (58, 44, 38),
        "dark": (34, 25, 21),
        "light": (80, 62, 53),
        "roughness": 0.54,
        "ring_freq": 5.6,
        "cathedral": 0.42,
        "pores": 0.36,
        "horizontal": True,
    },
    "charcoal_carcass": {
        "base": (38, 35, 34),
        "dark": (24, 22, 22),
        "light": (52, 48, 46),
        "roughness": 0.58,
        "ring_freq": 5.2,
        "cathedral": 0.18,
        "pores": 0.22,
    },
    "mocha_walnut": {
        "base": (94, 66, 49),
        "dark": (56, 37, 26),
        "light": (120, 88, 66),
        "roughness": 0.52,
        "ring_freq": 4.5,
        "cathedral": 0.66,
        "pores": 0.32,
        "horizontal": True,
    },
    "mocha_dark": {
        "base": (74, 52, 39),
        "dark": (42, 28, 20),
        "light": (98, 72, 54),
        "roughness": 0.50,
        "ring_freq": 4.8,
        "cathedral": 0.62,
        "pores": 0.32,
        "horizontal": True,
    },
    "lyon_walnut": {
        "base": (122, 78, 48),
        "dark": (78, 48, 28),
        "light": (150, 102, 66),
        "roughness": 0.48,
        "ring_freq": 4.6,
        "cathedral": 0.78,
        "pores": 0.28,
    },
    "giant_wood": {
        "base": (154, 102, 58),
        "dark": (106, 66, 34),
        "light": (182, 130, 80),
        "roughness": 0.50,
        "ring_freq": 4.0,
        "cathedral": 0.85,
        "pores": 0.30,
    },
    "lome_cherry": {
        "base": (166, 124, 82),
        "dark": (124, 88, 54),
        "light": (190, 148, 106),
        "roughness": 0.52,
        "ring_freq": 4.8,
        "cathedral": 0.68,
        "pores": 0.24,
    },
    "champagne_wood": {
        "base": (222, 202, 174),
        "dark": (196, 174, 146),
        "light": (236, 220, 196),
        "roughness": 0.46,
        "ring_freq": 4.5,
        "cathedral": 0.25,
        "pores": 0.12,
    },
    "sonoma_oak": {
        "base": (162, 130, 96),
        "dark": (120, 94, 66),
        "light": (186, 156, 122),
        "roughness": 0.56,
        "ring_freq": 5.2,
        "cathedral": 0.60,
        "pores": 0.30,
    },
    "sonoma_walnut_mix": {
        "base": (124, 100, 74),
        "dark": (88, 68, 48),
        "light": (150, 124, 96),
        "roughness": 0.56,
        "ring_freq": 5.4,
        "cathedral": 0.52,
        "pores": 0.34,
    },
    "regal_sonoma": {
        "base": (146, 128, 110),
        "dark": (110, 94, 78),
        "light": (172, 154, 134),
        "roughness": 0.56,
        "ring_freq": 5.0,
        "cathedral": 0.54,
        "pores": 0.30,
        "horizontal": True,
    },
    "weathered_taupe": {
        "base": (106, 99, 92),
        "dark": (76, 70, 65),
        "light": (132, 124, 116),
        "roughness": 0.60,
        "ring_freq": 5.2,
        "cathedral": 0.44,
        "pores": 0.32,
    },
    "modern_oak": {
        "base": (170, 138, 102),
        "dark": (130, 102, 70),
        "light": (194, 162, 126),
        "roughness": 0.54,
        "ring_freq": 4.4,
        "cathedral": 0.65,
        "pores": 0.26,
    },
    "honey_oak": {
        "base": (204, 152, 92),
        "dark": (166, 116, 62),
        "light": (224, 176, 118),
        "roughness": 0.48,
        "ring_freq": 4.5,
        "cathedral": 0.50,
        "pores": 0.22,
        "horizontal": True,
    },
    "rustic_oak": {
        "base": (116, 94, 74),
        "dark": (76, 60, 46),
        "light": (146, 122, 98),
        "roughness": 0.64,
        "ring_freq": 4.4,
        "cathedral": 0.72,
        "pores": 0.42,
    },
    "rustic_barn_plank": {
        "base": (152, 108, 72),
        "dark": (92, 62, 40),
        "light": (182, 138, 98),
        "roughness": 0.60,
        "ring_freq": 4.0,
        "cathedral": 0.78,
        "pores": 0.42,
        "planks": 4,
    },
    "slate_grey": {
        "base": (130, 126, 120),
        "dark": (92, 88, 84),
        "light": (158, 154, 148),
        "roughness": 0.58,
        "ring_freq": 5.5,
        "cathedral": 0.44,
        "pores": 0.36,
        "horizontal": True,
    },
    "smoky_walnut": {
        "base": (106, 95, 88),
        "dark": (72, 64, 58),
        "light": (132, 120, 112),
        "roughness": 0.55,
        "ring_freq": 5.0,
        "cathedral": 0.60,
        "pores": 0.32,
    },
    "charcoal_driftwood": {
        "base": (66, 69, 73),
        "dark": (40, 42, 46),
        "light": (92, 95, 100),
        "roughness": 0.64,
        "ring_freq": 5.2,
        "cathedral": 0.48,
        "pores": 0.40,
    },
    "whitewashed_oak": {
        "base": (214, 212, 207),
        "dark": (176, 172, 166),
        "light": (232, 230, 226),
        "roughness": 0.62,
        "ring_freq": 5.4,
        "cathedral": 0.42,
        "pores": 0.36,
        "horizontal": True,
    },
    "cream_oak": {
        "base": (214, 204, 188),
        "dark": (186, 174, 158),
        "light": (230, 222, 208),
        "roughness": 0.54,
        "ring_freq": 5.0,
        "cathedral": 0.38,
        "pores": 0.22,
    },
    "painted_white": {
        "base": (238, 237, 233),
        "dark": (222, 220, 215),
        "light": (246, 245, 242),
        "roughness": 0.44,
        "ring_freq": 5.2,
        "cathedral": 0.22,
        "pores": 0.10,
    },
    "ice_white": {
        "base": (242, 242, 240),
        "dark": (232, 232, 230),
        "light": (249, 249, 248),
        "roughness": 0.38,
        "ring_freq": 4.0,
        "cathedral": 0.10,
        "pores": 0.05,
    },
    "dark_farmhouse_panel": {
        "base": (44, 38, 35),
        "dark": (26, 22, 20),
        "light": (60, 52, 48),
        "roughness": 0.66,
        "ring_freq": 5.0,
        "cathedral": 0.40,
        "pores": 0.36,
    },
    "sofa_linen": {
        "base": (166, 154, 140),
        "dark": (138, 126, 112),
        "light": (188, 178, 164),
        "roughness": 0.86,
        "ring_freq": 12.0,
        "cathedral": 0.10,
        "pores": 0.45,
    },
}


# In-memory cache so regenerating 47 catalog models reuses identical seamless PNG textures instantly
_TEXTURE_CACHE: Dict[Tuple, Tuple[bytes, bytes]] = {}


def _encode_png(img: Image.Image) -> bytes:
    buf = io.BytesIO()
    img.save(buf, format="PNG", optimize=True)
    return buf.getvalue()


def generate_wood_textures(
    preset_key: str = "columbia_walnut",
    horizontal: Optional[bool] = None,
    size: int = 512,
    tint_override: Optional[Tuple[int, int, int]] = None,
) -> Tuple[bytes, bytes]:
    """
    Generate seamless tileable 2D (BaseColor PNG, Tangent-Space Normal Map PNG)
    for natural wood laminate/veneer with flowing cathedral rings & fine pore streaks.
    """
    spec = dict(WOOD_PRESETS.get(preset_key, WOOD_PRESETS["columbia_walnut"]))
    is_horiz = bool(spec.get("horizontal", False)) if horizontal is None else bool(horizontal)

    cache_key = ("wood", preset_key, is_horiz, size, tint_override)
    if cache_key in _TEXTURE_CACHE:
        return _TEXTURE_CACHE[cache_key]

    base = tint_override or spec["base"]
    if tint_override:
        br, bg, bb = tint_override
        dark = (max(16, int(br * 0.68)), max(14, int(bg * 0.66)), max(12, int(bb * 0.64)))
        light = (min(250, int(br * 1.16)), min(248, int(bg * 1.15)), min(246, int(bb * 1.14)))
    else:
        dark = spec["dark"]
        light = spec["light"]

    ring_freq = float(spec.get("ring_freq", 4.8))
    cathedral = float(spec.get("cathedral", 0.55))
    pores = float(spec.get("pores", 0.30))
    planks = int(spec.get("planks", 0))

    if np is not None:
        base_png, norm_png = _wood_numpy(size, base, dark, light, ring_freq, cathedral, pores, planks, is_horiz)
    else:
        base_png, norm_png = _wood_pil_fallback(size, base, dark, light, ring_freq, cathedral, pores, planks, is_horiz)

    _TEXTURE_CACHE[cache_key] = (base_png, norm_png)
    return base_png, norm_png


def _wood_numpy(
    size: int,
    base: Tuple[int, int, int],
    dark: Tuple[int, int, int],
    light: Tuple[int, int, int],
    ring_freq: float,
    cathedral: float,
    pores: float,
    planks: int,
    horizontal: bool,
) -> Tuple[bytes, bytes]:
    t = np.linspace(0.0, 2.0 * math.pi, size, endpoint=False, dtype=np.float32)
    u, v = np.meshgrid(t, t)
    if horizontal:
        u, v = v, u

    warp = (
        0.55 * np.sin(u * 2.0 + 0.7 * np.sin(v * 1.0))
        + 0.30 * np.cos(u * 3.0 - v * 1.0 + 1.1)
        + 0.18 * np.sin(u * 5.0 + v * 2.0)
        + cathedral * 0.65 * np.sin(v * 1.0 + 0.5 * np.cos(u * 2.0))
    )

    ring_phase = u * ring_freq + warp * 1.65
    rings = np.power(0.5 + 0.5 * np.sin(ring_phase), 0.78)

    fiber = (
        0.50 * np.sin(u * 31.0 + 1.8 * np.sin(v * 2.0))
        + 0.30 * np.cos(u * 67.0 - 0.9 * np.sin(v * 3.0))
        + 0.20 * np.sin(u * 127.0 + v * 4.0)
    )
    pore_streak = np.clip(-fiber - 0.45, 0.0, 1.0) * pores * 1.6
    band = 0.5 + 0.5 * np.sin(u * 1.0 + 0.4 * np.cos(v * 1.0))

    plank_seam = np.zeros_like(u)
    plank_tint = np.zeros_like(u)
    if planks > 1:
        p_idx = np.floor((u / (2.0 * math.pi)) * planks)
        plank_tint = ((p_idx % 3) - 1.0) * 0.13
        frac = ((u / (2.0 * math.pi)) * planks) % 1.0
        plank_seam = np.where((frac < 0.015) | (frac > 0.985), 1.0, 0.0)

    tone = 0.45 * rings + 0.20 * band + 0.15 * (0.5 + 0.5 * fiber) + 0.20 + plank_tint
    tone = np.clip(tone - pore_streak * 0.45 - plank_seam * 0.50, 0.0, 1.0)

    b_arr = np.array(base, dtype=np.float32)
    d_arr = np.array(dark, dtype=np.float32)
    l_arr = np.array(light, dtype=np.float32)

    low_mask = tone < 0.5
    t_low = np.clip(tone * 2.0, 0.0, 1.0)[..., None]
    t_high = np.clip((tone - 0.5) * 2.0, 0.0, 1.0)[..., None]
    rgb = np.where(
        low_mask[..., None],
        d_arr * (1.0 - t_low) + b_arr * t_low,
        b_arr * (1.0 - t_high) + l_arr * t_high,
    )
    rgb_u8 = np.clip(rgb, 10, 253).astype(np.uint8)
    base_img = Image.fromarray(rgb_u8, mode="RGB")

    height = 0.35 * rings + 0.25 * (0.5 + 0.5 * fiber) - pore_streak * 0.55 - plank_seam * 1.25
    strength = 1.35 if pores > 0.18 else 0.50
    gx = (np.roll(height, -1, axis=1) - np.roll(height, 1, axis=1)) * strength
    gy = (np.roll(height, -1, axis=0) - np.roll(height, 1, axis=0)) * strength
    nz = np.ones_like(gx)
    inv_len = 1.0 / np.sqrt(gx * gx + gy * gy + nz * nz)
    norm_u8 = np.clip(
        np.stack([(-gx * inv_len) * 0.5 + 0.5, (gy * inv_len) * 0.5 + 0.5, (nz * inv_len) * 0.5 + 0.5], axis=-1) * 255.0,
        0,
        255,
    ).astype(np.uint8)
    norm_img = Image.fromarray(norm_u8, mode="RGB")
    return _encode_png(base_img), _encode_png(norm_img)


def _wood_pil_fallback(
    size: int,
    base: Tuple[int, int, int],
    dark: Tuple[int, int, int],
    light: Tuple[int, int, int],
    ring_freq: float,
    cathedral: float,
    pores: float,
    planks: int,
    horizontal: bool,
) -> Tuple[bytes, bytes]:
    s = min(size, 256)
    rgb_buf = bytearray(s * s * 3)
    h_grid = [0.0] * (s * s)
    two_pi = 2.0 * math.pi
    inv_s = two_pi / s

    for y in range(s):
        vy = y * inv_s
        for x in range(s):
            ux = x * inv_s
            u_c, v_c = (vy, ux) if horizontal else (ux, vy)
            warp = 0.55 * math.sin(u_c * 2.0 + 0.7 * math.sin(v_c)) + cathedral * 0.5 * math.sin(v_c)
            rings = 0.5 + 0.5 * math.sin(u_c * ring_freq + warp * 1.5)
            fiber = 0.5 * math.sin(u_c * 29.0 + math.sin(v_c * 2.0)) + 0.3 * math.cos(u_c * 61.0)
            seam = 0.0
            if planks > 1:
                frac = ((u_c / two_pi) * planks) % 1.0
                if frac < 0.016 or frac > 0.984:
                    seam = 0.45
            tone = max(0.0, min(1.0, 0.50 * rings + 0.18 * (0.5 + 0.5 * fiber) + 0.28 - seam))
            if tone < 0.5:
                f = tone * 2.0
                r = int(dark[0] * (1 - f) + base[0] * f)
                g = int(dark[1] * (1 - f) + base[1] * f)
                b = int(dark[2] * (1 - f) + base[2] * f)
            else:
                f = (tone - 0.5) * 2.0
                r = int(base[0] * (1 - f) + light[0] * f)
                g = int(base[1] * (1 - f) + light[1] * f)
                b = int(base[2] * (1 - f) + light[2] * f)
            idx3 = (y * s + x) * 3
            rgb_buf[idx3] = max(10, min(253, r))
            rgb_buf[idx3 + 1] = max(10, min(253, g))
            rgb_buf[idx3 + 2] = max(10, min(253, b))
            h_grid[y * s + x] = tone

    base_img = Image.frombytes("RGB", (s, s), bytes(rgb_buf))
    if s != size:
        base_img = base_img.resize((size, size), Image.Resampling.BILINEAR)

    norm_buf = bytearray(s * s * 3)
    for y in range(s):
        ym = ((y - 1) % s) * s
        yp = ((y + 1) % s) * s
        row = y * s
        for x in range(s):
            gx = (h_grid[row + ((x + 1) % s)] - h_grid[row + ((x - 1) % s)]) * 1.2
            gy = (h_grid[yp + x] - h_grid[ym + x]) * 1.2
            inv_l = 1.0 / math.sqrt(gx * gx + gy * gy + 1.0)
            i3 = (row + x) * 3
            norm_buf[i3] = int((-gx * inv_l * 0.5 + 0.5) * 255)
            norm_buf[i3 + 1] = int((gy * inv_l * 0.5 + 0.5) * 255)
            norm_buf[i3 + 2] = int((inv_l * 0.5 + 0.5) * 255)
    norm_img = Image.frombytes("RGB", (s, s), bytes(norm_buf))
    if s != size:
        norm_img = norm_img.resize((size, size), Image.Resampling.BILINEAR)
    return _encode_png(base_img), _encode_png(norm_img)


def generate_woven_textures(
    base_rgb: Tuple[int, int, int] = (54, 40, 32),
    size: int = 256,
    is_fabric: bool = False,
) -> Tuple[bytes, bytes]:
    """Generate seamless woven basketweave wood or dark charcoal fabric weave + normal map."""
    cache_key = ("woven", base_rgb, size, is_fabric)
    if cache_key in _TEXTURE_CACHE:
        return _TEXTURE_CACHE[cache_key]

    br, bg, bb = base_rgb
    if np is not None:
        t = np.linspace(0.0, 2.0 * math.pi, size, endpoint=False, dtype=np.float32)
        u, v = np.meshgrid(t, t)
        if is_fabric:
            weave = 0.5 + 0.25 * np.sin(u * 48.0) * np.cos(v * 48.0) + 0.15 * np.sin(u * 96.0) + 0.10 * np.cos(v * 96.0)
            amp = 14.0
            n_strength = 1.4
        else:
            cell_u = np.floor((u / (2.0 * math.pi)) * 8.0)
            cell_v = np.floor((v / (2.0 * math.pi)) * 8.0)
            checker = ((cell_u + cell_v) % 2.0) > 0.5
            h_bar = np.sin(v * 16.0) * (0.65 + 0.35 * np.sin(u * 8.0))
            v_bar = np.sin(u * 16.0) * (0.65 + 0.35 * np.sin(v * 8.0))
            weave = 0.5 + 0.45 * np.where(checker, h_bar, v_bar)
            amp = 22.0
            n_strength = 2.2

        delta = (weave - 0.5) * amp
        r = np.clip(br + delta, 12, 245)
        g = np.clip(bg + delta * 0.94, 12, 245)
        b = np.clip(bb + delta * 0.88, 12, 245)
        base_img = Image.fromarray(np.stack([r, g, b], axis=-1).astype(np.uint8), mode="RGB")

        gx = (np.roll(weave, -1, axis=1) - np.roll(weave, 1, axis=1)) * n_strength
        gy = (np.roll(weave, -1, axis=0) - np.roll(weave, 1, axis=0)) * n_strength
        inv_l = 1.0 / np.sqrt(gx * gx + gy * gy + 1.0)
        norm_u8 = np.clip(
            np.stack([(-gx * inv_l) * 0.5 + 0.5, (gy * inv_l) * 0.5 + 0.5, inv_l * 0.5 + 0.5], axis=-1) * 255.0,
            0,
            255,
        ).astype(np.uint8)
        norm_img = Image.fromarray(norm_u8, mode="RGB")
        res = (_encode_png(base_img), _encode_png(norm_img))
    else:
        img = Image.new("RGB", (size, size), base_rgb)
        draw = ImageDraw.Draw(img)
        step = 6 if is_fabric else 16
        for y in range(0, size, step):
            for x in range(0, size, step):
                shade = 10 if ((x // step + y // step) % 2 == 0) else -10
                c = (max(10, min(245, br + shade)), max(10, min(245, bg + shade)), max(10, min(245, bb + shade)))
                draw.rectangle([x, y, x + step - 1, y + step - 1], fill=c)
        flat_norm = Image.new("RGB", (64, 64), (128, 128, 255))
        res = (_encode_png(img), _encode_png(flat_norm))

    _TEXTURE_CACHE[cache_key] = res
    return res


def extract_photo_palette(loaded_images: Dict[str, Image.Image]) -> Optional[Tuple[int, int, int]]:
    """
    Extract dominant natural furniture body color from the product's primary photo,
    ignoring studio ivory/white backdrops and deep black shadow creases.
    """
    img = loaded_images.get("front") or loaded_images.get("perspective") or next(iter(loaded_images.values()), None)
    if img is None:
        return None
    try:
        small = img.convert("RGBA").resize((64, 64), Image.Resampling.BILINEAR)
        pixels: List[Tuple[int, int, int]] = []
        for y in range(20, 50):
            for x in range(14, 50):
                r, g, b, a = small.getpixel((x, y))
                if a < 128:
                    continue
                if r > 236 and g > 232 and b > 224:
                    continue
                if r < 14 and g < 14 and b < 14:
                    continue
                pixels.append((r, g, b))
        if len(pixels) >= 18:
            rs = sorted(p[0] for p in pixels)
            gs = sorted(p[1] for p in pixels)
            bs = sorted(p[2] for p in pixels)
            mid = len(pixels) // 2
            return (
                (rs[mid] + sum(rs) // len(rs)) // 2,
                (gs[mid] + sum(gs) // len(gs)) // 2,
                (bs[mid] + sum(bs) // len(bs)) // 2,
            )
    except Exception:
        pass
    return None


def build_material_library(
    mat_spec: Dict[str, Any],
    loaded_images: Optional[Dict[str, Image.Image]] = None,
    tex_size: int = 512,
) -> Dict[str, Dict[str, Any]]:
    """
    Build the full PBR material definitions map for a furniture model.
    Only materials actually referenced by submeshes are embedded by the GLB/USDZ exporter.
    """
    primary_preset = mat_spec.get("primary", "columbia_walnut")
    secondary_preset = mat_spec.get("secondary", primary_preset)
    accent_preset = mat_spec.get("accent", secondary_preset)
    interior_preset = mat_spec.get("interior", primary_preset)
    photo_blend = float(mat_spec.get("photo_blend", 0.0))

    primary_tint = None
    if photo_blend > 0.0 and loaded_images:
        sampled = extract_photo_palette(loaded_images)
        if sampled is not None:
            p_base = WOOD_PRESETS.get(primary_preset, WOOD_PRESETS["columbia_walnut"])["base"]
            primary_tint = (
                int(sampled[0] * photo_blend + p_base[0] * (1.0 - photo_blend)),
                int(sampled[1] * photo_blend + p_base[1] * (1.0 - photo_blend)),
                int(sampled[2] * photo_blend + p_base[2] * (1.0 - photo_blend)),
            )

    def make_wood_mat(display_name: str, preset_key: str, force_horiz: Optional[bool] = None, tint=None) -> Dict[str, Any]:
        spec = WOOD_PRESETS.get(preset_key, WOOD_PRESETS["columbia_walnut"])
        bc_png, nm_png = generate_wood_textures(preset_key, horizontal=force_horiz, size=tex_size, tint_override=tint)
        return {
            "name": display_name,
            "baseColorPng": bc_png,
            "normalPng": nm_png,
            "normalScale": 0.42 if spec.get("pores", 0.25) > 0.15 else 0.16,
            "metallicFactor": 0.02,
            "roughnessFactor": float(spec.get("roughness", 0.52)),
            "doubleSided": False,
        }

    mats: Dict[str, Dict[str, Any]] = {
        "wood_primary": make_wood_mat("M_Wood_Primary", primary_preset, None, primary_tint),
        "wood_primary_h": make_wood_mat("M_Wood_Primary_Horiz", primary_preset, True, primary_tint),
        "wood_secondary": make_wood_mat("M_Wood_Secondary", secondary_preset, None),
        "wood_secondary_h": make_wood_mat("M_Wood_Secondary_Horiz", secondary_preset, True),
        "wood_accent": make_wood_mat("M_Wood_Accent", accent_preset, None),
        "wood_accent_h": make_wood_mat("M_Wood_Accent_Horiz", accent_preset, True),
        "wood_interior": make_wood_mat("M_Wood_Interior", interior_preset, True),
        "wood_dark_panel": make_wood_mat("M_Wood_DarkPanel", "dark_farmhouse_panel", False),
        "white_matte": {
            "name": "M_White_Matte",
            "baseColorFactor": [0.95, 0.95, 0.94, 1.0],
            "metallicFactor": 0.02,
            "roughnessFactor": 0.42,
            "doubleSided": False,
        },
        "metal_black": {
            "name": "M_Metal_MatteBlack",
            "baseColorFactor": [0.11, 0.11, 0.12, 1.0],
            "metallicFactor": 0.76,
            "roughnessFactor": 0.36,
            "doubleSided": False,
        },
        "metal_chrome": {
            "name": "M_Metal_BrushedChrome",
            "baseColorFactor": [0.86, 0.87, 0.89, 1.0],
            "metallicFactor": 0.92,
            "roughnessFactor": 0.20,
            "doubleSided": False,
        },
        "metal_brass": {
            "name": "M_Metal_BrushedBrass",
            "baseColorFactor": [0.80, 0.66, 0.42, 1.0],
            "metallicFactor": 0.86,
            "roughnessFactor": 0.26,
            "doubleSided": False,
        },
        "glass_clear": {
            "name": "M_Glass_ClearArchitectural",
            "baseColorFactor": [0.84, 0.92, 0.96, 0.24],
            "metallicFactor": 0.04,
            "roughnessFactor": 0.05,
            "alphaMode": "BLEND",
            "doubleSided": True,
        },
        "mirror_silver": {
            "name": "M_Mirror_SilverReflective",
            "baseColorFactor": [0.93, 0.95, 0.98, 1.0],
            "metallicFactor": 0.97,
            "roughnessFactor": 0.03,
            "doubleSided": False,
        },
        "shadow_dark": {
            "name": "M_Shadow_Recess",
            "baseColorFactor": [0.08, 0.07, 0.07, 1.0],
            "metallicFactor": 0.0,
            "roughnessFactor": 0.94,
            "doubleSided": False,
        },
    }

    # Aliases used by mesh_primitives defaults and fallback callers
    mats["wood_body"] = mats["wood_primary"]
    mats["wood_body_h"] = mats["wood_primary_h"]
    mats["wood_front"] = mats["wood_primary"]
    mats["wood_front_h"] = mats["wood_primary_h"]
    mats["leg_material"] = mats["metal_black"]

    fab_bc, fab_nm = generate_woven_textures((34, 33, 36), size=256, is_fabric=True)
    mats["fabric_quilted"] = {
        "name": "M_Fabric_CharcoalQuilted",
        "baseColorPng": fab_bc,
        "normalPng": fab_nm,
        "normalScale": 0.68,
        "metallicFactor": 0.02,
        "roughnessFactor": 0.84,
        "doubleSided": False,
    }
    wov_bc, wov_nm = generate_woven_textures((50, 35, 27), size=256, is_fabric=False)
    mats["wood_woven"] = {
        "name": "M_Wood_Basketweave",
        "baseColorPng": wov_bc,
        "normalPng": wov_nm,
        "normalScale": 0.72,
        "metallicFactor": 0.03,
        "roughnessFactor": 0.58,
        "doubleSided": False,
    }
    return mats


def infer_generic_material_spec(name: str, archetype: str = "cabinet") -> Dict[str, Any]:
    """Infer a rich PBR material spec from product name & archetype for custom/new products."""
    n = re.sub(r"<[^>]+>", " ", name or "").lower()
    is_pure_white = any(k in n for k in ["trắng", "white", "ice white", "ivory"]) and not any(
        k in n for k in ["sồi", "oak", "óc chó", "walnut", "two-tone", "farmhouse", "rustic"]
    )
    if is_pure_white:
        return {"primary": "ice_white", "secondary": "painted_white", "accent": "painted_white", "interior": "painted_white", "photo_blend": 0.0}
    if any(k in n for k in ["vàng & nâu", "two-tone", "ever fresh"]):
        return {"primary": "dark_wenge", "secondary": "honey_oak", "accent": "dark_wenge", "interior": "dark_wenge", "photo_blend": 0.0}
    if any(k in n for k in ["milky wenge"]):
        return {"primary": "dark_wenge_h", "secondary": "cream_oak", "accent": "dark_wenge_h", "interior": "cream_oak", "photo_blend": 0.0}
    if any(k in n for k in ["xám", "grey", "gray", "slate"]):
        return {"primary": "slate_grey", "secondary": "slate_grey", "accent": "slate_grey", "interior": "slate_grey", "photo_blend": 0.20}
    if any(k in n for k in ["farmhouse", "willowbrook"]):
        return {"primary": "rustic_oak", "secondary": "dark_wenge", "accent": "painted_white", "interior": "rustic_oak", "photo_blend": 0.0}
    if any(k in n for k in ["sồi", "oak"]) and any(k in n for k in ["trắng", "white"]):
        return {"primary": "sonoma_oak", "secondary": "painted_white", "accent": "painted_white", "interior": "sonoma_oak", "photo_blend": 0.15}
    if any(k in n for k in ["wenge", "nâu trầm", "espresso"]):
        return {"primary": "dark_wenge", "secondary": "dark_wenge", "accent": "dark_wenge", "interior": "dark_wenge", "photo_blend": 0.12}
    if any(k in n for k in ["mocha"]):
        return {"primary": "mocha_walnut", "secondary": "mocha_walnut", "accent": "mocha_walnut", "interior": "mocha_walnut", "photo_blend": 0.15}
    if any(k in n for k in ["lyon"]):
        return {"primary": "lyon_walnut", "secondary": "champagne_wood", "accent": "champagne_wood", "interior": "lyon_walnut", "photo_blend": 0.12}
    if any(k in n for k in ["giant wood"]):
        return {"primary": "giant_wood", "secondary": "champagne_wood", "accent": "ice_white", "interior": "giant_wood", "photo_blend": 0.12}
    if any(k in n for k in ["anh đào", "cherry"]):
        return {"primary": "lome_cherry", "secondary": "champagne_wood", "accent": "painted_white", "interior": "lome_cherry", "photo_blend": 0.15}
    if any(k in n for k in ["barn door", "avenbury"]):
        return {"primary": "charcoal_driftwood", "secondary": "whitewashed_oak", "accent": "rustic_barn_plank", "interior": "charcoal_driftwood", "photo_blend": 0.0}
    if any(k in n for k in ["rustic"]):
        return {"primary": "rustic_oak", "secondary": "painted_white", "accent": "rustic_barn_plank", "interior": "rustic_oak", "photo_blend": 0.15}
    if any(k in n for k in ["linear"]):
        return {"primary": "linear_walnut", "secondary": "linear_walnut", "accent": "dark_wenge", "interior": "linear_walnut", "photo_blend": 0.15}
    if any(k in n for k in ["sồi", "oak", "sonoma", "natural", "tự nhiên"]):
        return {"primary": "sonoma_oak", "secondary": "modern_oak", "accent": "modern_oak", "interior": "sonoma_oak", "photo_blend": 0.22}
    if any(k in n for k in ["óc chó", "walnut", "columbia"]):
        return {"primary": "columbia_walnut", "secondary": "columbia_walnut", "accent": "columbia_walnut", "interior": "columbia_walnut", "photo_blend": 0.18}
    if archetype in ("sofa", "bed"):
        return {"primary": "sofa_linen", "secondary": "sonoma_oak", "accent": "sonoma_oak", "interior": "sofa_linen", "photo_blend": 0.30}
    return {"primary": "columbia_walnut", "secondary": "sonoma_oak", "accent": "sonoma_oak", "interior": "columbia_walnut", "photo_blend": 0.30}
