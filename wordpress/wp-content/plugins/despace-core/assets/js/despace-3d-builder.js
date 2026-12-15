/**
 * DeSpace — Integrated WP Admin "Dựng 3D" Interactive Studio Engine (PBR v4.0)
 *
 * Ports the DeSpace photo-calibrated blueprint + procedural 2D wood/fabric/normal
 * PBR material system directly into WordPress Admin using bundled Three.js,
 * GLTFExporter (.glb), and a pure-JS 64-byte aligned Apple AR (.usdz) packer.
 */

const CFG = window.DESPACE_3D_BUILDER_CONFIG || {};

/* ============================================================================
 * 1. CALIBRATED PBR v4.0 MATERIAL PRESETS (MATCHING DESPACE CATALOG)
 * ========================================================================== */

const MATERIAL_PRESETS = {
	oak_natural:             { label: 'Gỗ Sồi Tự Nhiên (Natural Oak)',       kind: 'wood',   base: '#c89b6e', grain: '#a7794e', roughness: 0.56, metalness: 0.03, cathedral: true },
	oak_honey:               { label: 'Gỗ Sồi Mật Ong (Honey Oak)',          kind: 'wood',   base: '#c98d4c', grain: '#9b642c', roughness: 0.52, metalness: 0.03, cathedral: true },
	oak_smoked:              { label: 'Gỗ Sồi Xông Khói (Smoked Oak)',       kind: 'wood',   base: '#8a6f56', grain: '#614a37', roughness: 0.58, metalness: 0.03, cathedral: true },
	oak_warm_grey:           { label: 'Gỗ Sồi Xám Ấm (Warm Grey Oak)',       kind: 'wood',   base: '#a39585', grain: '#7b6e5f', roughness: 0.58, metalness: 0.03, cathedral: false },
	oak_light_ash:           { label: 'Gỗ Tần Bì Sáng (Light Ash)',          kind: 'wood',   base: '#d9c3a5', grain: '#bea382', roughness: 0.55, metalness: 0.02, cathedral: false },
	oak_rustic:              { label: 'Gỗ Sồi Mộc Cổ Điển (Rustic Oak)',     kind: 'wood',   base: '#a67b51', grain: '#724d2c', roughness: 0.64, metalness: 0.03, cathedral: true },
	oak_amber:               { label: 'Gỗ Sồi Hổ Phách (Amber Oak)',         kind: 'wood',   base: '#b8763e', grain: '#864e21', roughness: 0.50, metalness: 0.03, cathedral: true },
	walnut_medium:           { label: 'Gỗ Óc Chó (Medium Walnut)',           kind: 'wood',   base: '#6f4c36', grain: '#492f1f', roughness: 0.50, metalness: 0.04, cathedral: true },
	walnut_dark:             { label: 'Gỗ Óc Chó Trầm (Dark Walnut)',        kind: 'wood',   base: '#4d3527', grain: '#2e1d13', roughness: 0.48, metalness: 0.04, cathedral: true },
	walnut_espresso:         { label: 'Gỗ Nâu Espresso',                     kind: 'wood',   base: '#3b2920', grain: '#241710', roughness: 0.46, metalness: 0.05, cathedral: false },
	brown_mocha:             { label: 'Nâu Mocha Ấm',                        kind: 'wood',   base: '#7a5945', grain: '#583d2d', roughness: 0.54, metalness: 0.03, cathedral: false },
	white_pure:              { label: 'Trắng Tuyết Mờ (Pure Matte White)',   kind: 'paint',  base: '#f2f0ec', grain: '#e5e2dc', roughness: 0.44, metalness: 0.02 },
	white_cream:             { label: 'Trắng Kem Ấm (Cream White)',          kind: 'paint',  base: '#ebe4d6', grain: '#dfd6c5', roughness: 0.48, metalness: 0.02 },
	beige_linen:             { label: 'Be Vải Lanh (Warm Linen)',            kind: 'paint',  base: '#d8cbb8', grain: '#c6b69f', roughness: 0.66, metalness: 0.01 },
	grey_warm_taupe:         { label: 'Xám Nâu Taupe (Warm Taupe)',          kind: 'paint',  base: '#9b9187', grain: '#847a70', roughness: 0.52, metalness: 0.02 },
	grey_slate_blue:         { label: 'Xanh Xám Đá (Slate Blue)',            kind: 'paint',  base: '#5c6b78', grain: '#485560', roughness: 0.50, metalness: 0.03 },
	charcoal_matte:          { label: 'Than Chì Mờ (Charcoal Matte)',        kind: 'paint',  base: '#36383b', grain: '#282a2d', roughness: 0.52, metalness: 0.05 },
	black_matte:             { label: 'Đen Tuyền Mờ (Matte Black)',          kind: 'paint',  base: '#202022', grain: '#141416', roughness: 0.46, metalness: 0.08 },
	fabric_charcoal_quilted: { label: 'Vải Chần Bông Than Chì (Quilted)',    kind: 'quilted', base: '#3e4044', grain: '#232528', roughness: 0.88, metalness: 0.01 },
	wood_basketweave:        { label: 'Gỗ Nan Đan Chéo (Basketweave)',       kind: 'weave',  base: '#b9895b', grain: '#7b5330', roughness: 0.62, metalness: 0.02 },
	metal_dark_iron:         { label: 'Sắt Rèn Cổ (Dark Iron)',              kind: 'metal',  base: '#2c2b2a', grain: '#1a1918', roughness: 0.36, metalness: 0.86 },
	metal_black_steel:       { label: 'Thép Sơn Đen Mờ (Black Steel)',       kind: 'metal',  base: '#1f2022', grain: '#121314', roughness: 0.32, metalness: 0.82 },
	metal_chrome:            { label: 'Inox Bóng (Polished Chrome)',         kind: 'metal',  base: '#d8dde2', grain: '#b9c0c8', roughness: 0.14, metalness: 0.95 },
	metal_brass:             { label: 'Đồng Xước Mờ (Brushed Brass)',        kind: 'metal',  base: '#c59d4f', grain: '#9b7733', roughness: 0.24, metalness: 0.90 },
};

const HANDLE_MATERIAL_MAP = {
	matte_black: 'metal_black_steel',
	dark_iron:   'metal_dark_iron',
	chrome:      'metal_chrome',
	brass:       'metal_brass',
	oak_natural: 'oak_natural',
	white_matte: 'white_pure',
};

/* ============================================================================
 * 2. 12 FLAGSHIP PHOTO-CALIBRATED QUICK BLUEPRINT TEMPLATES
 * ========================================================================== */

const QUICK_BLUEPRINTS = [
	{
		id: 'grace_oak',
		title: 'Sồi Hiện Đại A-Frame',
		sub: 'Grace • 2 cánh + hộc mở',
		swatch: ['#c89b6e', '#202022'],
		bp: {
			archetype: 'shoe_cabinet', width: 100, depth: 36, height: 108,
			doors: 2, drawers: 1, shelves: 4, door_style: 'flat',
			handle_style: 'bar', handle_pos: 'edge_mid', handle_mat: 'matte_black',
			leg_style: 'a_frame', leg_h: 16, open_center_niche: false, open_top_niche: true,
			external_drawer: true, has_sliding_door: false, has_lock: false,
			thick_top: false, glass_cubbies: false, asymmetric_shelves: false,
			primary_preset: 'oak_natural', secondary_preset: 'oak_natural',
			top_preset: 'oak_natural', accent_preset: 'oak_natural', interior_preset: 'oak_light_ash',
		},
	},
	{
		id: 'metro_louver',
		title: 'Cánh Nan Chớp Hở',
		sub: 'Metro / Ever Fresh',
		swatch: ['#b8763e', '#6f4c36'],
		bp: {
			archetype: 'shoe_cabinet', width: 110, depth: 38, height: 112,
			doors: 3, drawers: 0, shelves: 5, door_style: 'open_louver',
			handle_style: 'bar', handle_pos: 'edge_top', handle_mat: 'matte_black',
			leg_style: 'tapered_square', leg_h: 14, open_center_niche: false, open_top_niche: false,
			external_drawer: false, has_sliding_door: false, has_lock: false,
			thick_top: false, glass_cubbies: false, asymmetric_shelves: false,
			primary_preset: 'oak_amber', secondary_preset: 'oak_amber',
			top_preset: 'oak_amber', accent_preset: 'metal_black_steel', interior_preset: 'oak_natural',
		},
	},
	{
		id: 'skyline_vent',
		title: 'Khe Thoáng Gió Đứng',
		sub: 'Skyline / Tower',
		swatch: ['#ebe4d6', '#c89b6e'],
		bp: {
			archetype: 'shoe_cabinet', width: 90, depth: 36, height: 120,
			doors: 2, drawers: 1, shelves: 5, door_style: 'vent_slot',
			handle_style: 'wood_block', handle_pos: 'edge_mid', handle_mat: 'oak_natural',
			leg_style: 'tapered_round', leg_h: 15, open_center_niche: false, open_top_niche: false,
			external_drawer: true, has_sliding_door: false, has_lock: false,
			thick_top: true, glass_cubbies: false, asymmetric_shelves: false,
			primary_preset: 'white_cream', secondary_preset: 'white_cream',
			top_preset: 'oak_natural', accent_preset: 'oak_natural', interior_preset: 'white_pure',
		},
	},
	{
		id: 'rune_grooved',
		title: 'Cánh Khắc 4 Rãnh Dọc',
		sub: 'Rune / Thyme',
		swatch: ['#c98d4c', '#c59d4f'],
		bp: {
			archetype: 'shoe_cabinet', width: 120, depth: 38, height: 105,
			doors: 3, drawers: 2, shelves: 4, door_style: 'grooved',
			handle_style: 'knob', handle_pos: 'edge_top', handle_mat: 'brass',
			leg_style: 'tapered_round', leg_h: 16, open_center_niche: false, open_top_niche: false,
			external_drawer: true, has_sliding_door: false, has_lock: false,
			thick_top: false, glass_cubbies: false, asymmetric_shelves: false,
			primary_preset: 'oak_honey', secondary_preset: 'oak_honey',
			top_preset: 'oak_honey', accent_preset: 'oak_honey', interior_preset: 'oak_light_ash',
		},
	},
	{
		id: 'willowbrook_x',
		title: 'Farmhouse Chữ X',
		sub: 'Willowbrook X-Brace',
		swatch: ['#f2f0ec', '#a67b51'],
		bp: {
			archetype: 'shoe_cabinet', width: 118, depth: 40, height: 104,
			doors: 2, drawers: 2, shelves: 4, door_style: 'x_brace',
			handle_style: 'cup', handle_pos: 'center', handle_mat: 'dark_iron',
			leg_style: 'plinth', leg_h: 8, open_center_niche: true, open_top_niche: false,
			external_drawer: true, has_sliding_door: false, has_lock: false,
			thick_top: true, glass_cubbies: false, asymmetric_shelves: false,
			primary_preset: 'white_pure', secondary_preset: 'white_pure',
			top_preset: 'oak_rustic', accent_preset: 'metal_dark_iron', interior_preset: 'white_cream',
		},
	},
	{
		id: 'avenbury_barn',
		title: 'Cửa Lùa Barn Door',
		sub: 'Avenbury Ray Sắt Trượt',
		swatch: ['#a67b51', '#2c2b2a'],
		bp: {
			archetype: 'shoe_cabinet', width: 125, depth: 40, height: 98,
			doors: 1, drawers: 0, shelves: 4, door_style: 'barn_door',
			handle_style: 'bar', handle_pos: 'edge_mid', handle_mat: 'dark_iron',
			leg_style: 'plinth', leg_h: 7, open_center_niche: true, open_top_niche: false,
			external_drawer: false, has_sliding_door: true, has_lock: false,
			thick_top: true, glass_cubbies: false, asymmetric_shelves: false,
			primary_preset: 'oak_rustic', secondary_preset: 'oak_smoked',
			top_preset: 'walnut_medium', accent_preset: 'metal_dark_iron', interior_preset: 'oak_light_ash',
		},
	},
	{
		id: 'reflect_mirror',
		title: 'Cánh Gương Soi Toàn Thân',
		sub: 'Reflect / Shine',
		swatch: ['#d8dde2', '#8a6f56'],
		bp: {
			archetype: 'shoe_cabinet', width: 80, depth: 36, height: 180,
			doors: 2, drawers: 0, shelves: 6, door_style: 'mirror',
			handle_style: 'curved_bow', handle_pos: 'edge_mid', handle_mat: 'chrome',
			leg_style: 'plinth', leg_h: 6, open_center_niche: false, open_top_niche: false,
			external_drawer: false, has_sliding_door: false, has_lock: false,
			thick_top: false, glass_cubbies: false, asymmetric_shelves: false,
			primary_preset: 'oak_smoked', secondary_preset: 'oak_smoked',
			top_preset: 'oak_smoked', accent_preset: 'metal_chrome', interior_preset: 'white_cream',
		},
	},
	{
		id: 'zest_quilted',
		title: 'Vải Chần Bông + Nan Đan',
		sub: 'Zest Signature',
		swatch: ['#3e4044', '#b9895b'],
		bp: {
			archetype: 'shoe_cabinet', width: 115, depth: 38, height: 102,
			doors: 2, drawers: 0, shelves: 4, door_style: 'quilted_weave',
			handle_style: 'knob', handle_pos: 'edge_mid', handle_mat: 'brass',
			leg_style: 'steel_frame', leg_h: 18, open_center_niche: false, open_top_niche: false,
			external_drawer: false, has_sliding_door: false, has_lock: false,
			thick_top: false, glass_cubbies: false, asymmetric_shelves: false,
			primary_preset: 'walnut_medium', secondary_preset: 'fabric_charcoal_quilted',
			top_preset: 'walnut_medium', accent_preset: 'metal_black_steel', interior_preset: 'oak_natural',
		},
	},
	{
		id: 'shelvo_glass',
		title: 'Tủ Sách Cánh Kính 3×2',
		sub: 'Shelvo Chống Bụi',
		swatch: ['#c89b6e', '#dff2f6'],
		bp: {
			archetype: 'bookcase', width: 90, depth: 36, height: 182,
			doors: 2, drawers: 0, shelves: 5, door_style: 'glass_framed',
			handle_style: 'knob', handle_pos: 'edge_mid', handle_mat: 'brass',
			leg_style: 'tapered_square', leg_h: 12, open_center_niche: false, open_top_niche: false,
			external_drawer: false, has_sliding_door: false, has_lock: false,
			thick_top: true, glass_cubbies: true, asymmetric_shelves: false,
			primary_preset: 'oak_natural', secondary_preset: 'oak_natural',
			top_preset: 'oak_natural', accent_preset: 'oak_natural', interior_preset: 'oak_light_ash',
		},
	},
	{
		id: 'aura_open_shelf',
		title: 'Kệ Sách Mở Bất Đối Xứng',
		sub: 'Aura Modern Display',
		swatch: ['#6f4c36', '#d9c3a5'],
		bp: {
			archetype: 'bookcase', width: 110, depth: 34, height: 178,
			doors: 0, drawers: 0, shelves: 5, door_style: 'flat',
			handle_style: 'none', handle_pos: 'edge_mid', handle_mat: 'matte_black',
			leg_style: 'steel_frame', leg_h: 14, open_center_niche: false, open_top_niche: false,
			external_drawer: false, has_sliding_door: false, has_lock: false,
			thick_top: false, glass_cubbies: false, asymmetric_shelves: true,
			primary_preset: 'walnut_medium', secondary_preset: 'walnut_medium',
			top_preset: 'walnut_medium', accent_preset: 'metal_black_steel', interior_preset: 'walnut_medium',
		},
	},
	{
		id: 'vault_wardrobe',
		title: 'Tủ Quần Áo + Thanh Treo',
		sub: 'Vault / Nexa Có Khóa',
		swatch: ['#4d3527', '#d8dde2'],
		bp: {
			archetype: 'wardrobe', width: 120, depth: 56, height: 205,
			doors: 2, drawers: 2, shelves: 2, door_style: 'panel_recessed',
			handle_style: 'bar', handle_pos: 'edge_mid', handle_mat: 'matte_black',
			leg_style: 'plinth', leg_h: 8, open_center_niche: false, open_top_niche: false,
			external_drawer: true, has_sliding_door: false, has_lock: true,
			thick_top: false, glass_cubbies: false, asymmetric_shelves: false,
			primary_preset: 'walnut_dark', secondary_preset: 'walnut_dark',
			top_preset: 'walnut_dark', accent_preset: 'metal_black_steel', interior_preset: 'oak_light_ash',
		},
	},
	{
		id: 'nova_sideboard',
		title: 'Sideboard Hiện Đại 4 Cánh',
		sub: 'Tủ Trang Trí Phòng Khách',
		swatch: ['#5c6b78', '#c59d4f'],
		bp: {
			archetype: 'cabinet', width: 150, depth: 42, height: 84,
			doors: 4, drawers: 0, shelves: 2, door_style: 'grooved',
			handle_style: 'bar', handle_pos: 'edge_top', handle_mat: 'brass',
			leg_style: 'steel_frame', leg_h: 18, open_center_niche: false, open_top_niche: false,
			external_drawer: false, has_sliding_door: false, has_lock: false,
			thick_top: true, glass_cubbies: false, asymmetric_shelves: false,
			primary_preset: 'grey_slate_blue', secondary_preset: 'grey_slate_blue',
			top_preset: 'oak_natural', accent_preset: 'metal_brass', interior_preset: 'white_cream',
		},
	},
];

/* ============================================================================
 * 3. COLOR & TEXTURE PROCEDURAL ENGINE (2D WOOD / QUILT / WEAVE + NORMAL MAPS)
 * ========================================================================== */

function hexToRgb(hex) {
	const m = /^#?([0-9a-f]{6})$/i.exec(String(hex || '').trim());
	if (!m) return [200, 155, 110];
	const v = parseInt(m[1], 16);
	return [(v >> 16) & 255, (v >> 8) & 255, v & 255];
}

function rgbToHex(r, g, b) {
	const clamp = (n) => Math.max(0, Math.min(255, Math.round(n)));
	return '#' + [clamp(r), clamp(g), clamp(b)].map((n) => n.toString(16).padStart(2, '0')).join('');
}

function darkenHex(hex, factor = 0.76) {
	const [r, g, b] = hexToRgb(hex);
	return rgbToHex(r * factor, g * factor, b * factor);
}

function lerp(a, b, t) {
	return a + (b - a) * t;
}

function hash2D(x, y, seed = 1337) {
	let n = Math.sin(x * 127.1 + y * 311.7 + seed * 74.7) * 43758.5453123;
	return n - Math.floor(n);
}

function valueNoise2D(x, y, seed = 1337) {
	const ix = Math.floor(x);
	const iy = Math.floor(y);
	const fx = x - ix;
	const fy = y - iy;
	const ux = fx * fx * (3 - 2 * fx);
	const uy = fy * fy * (3 - 2 * fy);
	const a = hash2D(ix, iy, seed);
	const b = hash2D(ix + 1, iy, seed);
	const c = hash2D(ix, iy + 1, seed);
	const d = hash2D(ix + 1, iy + 1, seed);
	return lerp(lerp(a, b, ux), lerp(c, d, ux), uy);
}

function fbm2D(x, y, seed = 1337) {
	let val = 0;
	let amp = 0.5;
	let freq = 1;
	for (let i = 0; i < 4; i++) {
		val += amp * valueNoise2D(x * freq, y * freq, seed + i * 19);
		freq *= 2.02;
		amp *= 0.5;
	}
	return val;
}

function createProceduralTexturePair(THREE, spec, customHex = '') {
	const size = 256;
	const albedoCanvas = document.createElement('canvas');
	albedoCanvas.width = size;
	albedoCanvas.height = size;
	const aCtx = albedoCanvas.getContext('2d');
	const aImg = aCtx.createImageData(size, size);

	const normalCanvas = document.createElement('canvas');
	normalCanvas.width = size;
	normalCanvas.height = size;
	const nCtx = normalCanvas.getContext('2d');
	const nImg = nCtx.createImageData(size, size);

	const baseHex = customHex && /^#[0-9a-f]{6}$/i.test(customHex) ? customHex : spec.base;
	const grainHex = customHex && /^#[0-9a-f]{6}$/i.test(customHex) ? darkenHex(customHex, spec.kind === 'paint' ? 0.94 : 0.74) : spec.grain;
	const baseRgb = hexToRgb(baseHex);
	const grainRgb = hexToRgb(grainHex);

	const heights = new Float32Array(size * size);
	const kind = spec.kind || 'wood';

	for (let y = 0; y < size; y++) {
		const ny = y / size;
		for (let x = 0; x < size; x++) {
			const nx = x / size;
			let t = 0;
			let h = 0.5;

			if (kind === 'wood') {
				const warp = fbm2D(nx * 3.5, ny * 1.4, 41) * 0.28;
				const rings = spec.cathedral
					? Math.sin((nx * 14.0 + Math.sin(ny * Math.PI * 2) * 1.15 + warp * 9.0) * Math.PI)
					: Math.sin((nx * 18.0 + warp * 5.0) * Math.PI);
				const fine = fbm2D(nx * 24.0, ny * 3.5, 97);
				const pore = valueNoise2D(nx * 56.0, ny * 8.0, 173);
				const plankSeam = (Math.abs((nx * 3) % 1 - 0.5) > 0.488) ? 0.35 : 0;
				t = Math.max(0, Math.min(1, 0.42 + rings * 0.24 + (fine - 0.5) * 0.25 + (pore > 0.88 ? 0.14 : 0) + plankSeam));
				h = 0.52 - t * 0.32 - plankSeam * 0.45;
			} else if (kind === 'quilted') {
				const u = (nx * 6 + ny * 6) % 1;
				const v = (nx * 6 - ny * 6 + 12) % 1;
				const du = Math.min(u, 1 - u);
				const dv = Math.min(v, 1 - v);
				const stitch = Math.min(du, dv);
				const pillow = Math.pow(Math.min(1, stitch * 4.2), 0.55);
				const weave = (Math.sin(nx * 180) * Math.sin(ny * 180)) * 0.06;
				t = Math.max(0, Math.min(1, 1.0 - pillow * 0.85 + weave));
				h = pillow * 0.85 + weave * 0.2;
			} else if (kind === 'weave') {
				const gx = nx * 10;
				const gy = ny * 10;
				const ix = Math.floor(gx);
				const iy = Math.floor(gy);
				const fx = gx - ix;
				const fy = gy - iy;
				const horizontal = (ix + iy) % 2 === 0;
				const arch = horizontal ? Math.sin(fx * Math.PI) : Math.sin(fy * Math.PI);
				const groove = horizontal ? Math.sin(fy * Math.PI) : Math.sin(fx * Math.PI);
				const woodMicro = fbm2D(nx * 18, ny * 18, 223) * 0.18;
				h = arch * 0.55 + groove * 0.35;
				t = Math.max(0, Math.min(1, 1.0 - h * 0.85 + woodMicro));
			} else if (kind === 'metal') {
				const brush = fbm2D(nx * 4.0, ny * 48.0, 311);
				t = 0.35 + (brush - 0.5) * 0.22;
				h = 0.5 + (brush - 0.5) * 0.12;
			} else {
				// Satin matte paint with ultra-subtle micro-stipple
				const stipple = valueNoise2D(nx * 42, ny * 42, 409);
				t = 0.25 + (stipple - 0.5) * 0.12;
				h = 0.5 + (stipple - 0.5) * 0.06;
			}

			heights[y * size + x] = h;
			const idx = (y * size + x) * 4;
			aImg.data[idx]     = Math.round(lerp(baseRgb[0], grainRgb[0], t));
			aImg.data[idx + 1] = Math.round(lerp(baseRgb[1], grainRgb[1], t));
			aImg.data[idx + 2] = Math.round(lerp(baseRgb[2], grainRgb[2], t));
			aImg.data[idx + 3] = 255;
		}
	}
	aCtx.putImageData(aImg, 0, 0);

	// Derive tangent-space normal map from heightfield via Sobel-like central differences
	const strength = kind === 'quilted' ? 3.2 : kind === 'weave' ? 2.8 : kind === 'wood' ? 1.45 : 0.45;
	for (let y = 0; y < size; y++) {
		const ym = (y - 1 + size) % size;
		const yp = (y + 1) % size;
		for (let x = 0; x < size; x++) {
			const xm = (x - 1 + size) % size;
			const xp = (x + 1) % size;
			const dx = (heights[y * size + xp] - heights[y * size + xm]) * strength;
			const dy = (heights[yp * size + x] - heights[ym * size + x]) * strength;
			let nxv = -dx;
			let nyv = -dy;
			let nzv = 1.0;
			const len = Math.hypot(nxv, nyv, nzv) || 1;
			nxv /= len;
			nyv /= len;
			nzv /= len;
			const idx = (y * size + x) * 4;
			nImg.data[idx]     = Math.round((nxv * 0.5 + 0.5) * 255);
			nImg.data[idx + 1] = Math.round((nyv * 0.5 + 0.5) * 255);
			nImg.data[idx + 2] = Math.round((nzv * 0.5 + 0.5) * 255);
			nImg.data[idx + 3] = 255;
		}
	}
	nCtx.putImageData(nImg, 0, 0);

	const map = new THREE.CanvasTexture(albedoCanvas);
	map.colorSpace = THREE.SRGBColorSpace;
	map.wrapS = THREE.RepeatWrapping;
	map.wrapT = THREE.RepeatWrapping;
	map.anisotropy = 8;

	const normalMap = new THREE.CanvasTexture(normalCanvas);
	normalMap.colorSpace = THREE.NoColorSpace;
	normalMap.wrapS = THREE.RepeatWrapping;
	normalMap.wrapT = THREE.RepeatWrapping;
	normalMap.anisotropy = 8;

	return { map, normalMap, albedoCanvas };
}

/* ============================================================================
 * 4. BEVELED & BOX-UV GEOMETRY PRIMITIVES (V4.0 ARCHITECTURAL DETAIL)
 * ========================================================================== */

function applyBoxUVs(geometry, uvScale = 1.35) {
	const pos = geometry.attributes.position;
	const norm = geometry.attributes.normal;
	if (!pos || !norm) return geometry;
	const uv = new Float32Array(pos.count * 2);
	for (let i = 0; i < pos.count; i++) {
		const x = pos.getX(i);
		const y = pos.getY(i);
		const z = pos.getZ(i);
		const ax = Math.abs(norm.getX(i));
		const ay = Math.abs(norm.getY(i));
		const az = Math.abs(norm.getZ(i));
		if (ay >= ax && ay >= az) {
			uv[i * 2]     = x * uvScale;
			uv[i * 2 + 1] = z * uvScale;
		} else if (ax >= ay && ax >= az) {
			uv[i * 2]     = z * uvScale;
			uv[i * 2 + 1] = y * uvScale;
		} else {
			uv[i * 2]     = x * uvScale;
			uv[i * 2 + 1] = y * uvScale;
		}
	}
	geometry.setAttribute('uv', new THREE_REF.BufferAttribute(uv, 2));
	return geometry;
}

let THREE_REF = null;

function makeBeveledPanelGeo(w, h, d, bevel = 0.0022) {
	const THREE = THREE_REF;
	const b = Math.min(bevel, Math.abs(w) * 0.16, Math.abs(h) * 0.16, Math.abs(d) * 0.16);
	if (b < 0.0005 || w < 0.008 || h < 0.008 || d < 0.008) {
		const g = new THREE.BoxGeometry(Math.max(0.002, w), Math.max(0.002, h), Math.max(0.002, d));
		return applyBoxUVs(g);
	}
	const iw = Math.max(0.002, w - 2 * b);
	const ih = Math.max(0.002, h - 2 * b);
	const id = Math.max(0.002, d - 2 * b);
	const shape = new THREE.Shape();
	shape.moveTo(-iw / 2, -ih / 2);
	shape.lineTo(iw / 2, -ih / 2);
	shape.lineTo(iw / 2, ih / 2);
	shape.lineTo(-iw / 2, ih / 2);
	shape.closePath();

	const geo = new THREE.ExtrudeGeometry(shape, {
		depth: id,
		bevelEnabled: true,
		bevelSegments: 1,
		steps: 1,
		bevelSize: b,
		bevelThickness: b,
		curveSegments: 1,
	});
	geo.translate(0, 0, -id / 2);
	geo.computeVertexNormals();
	return applyBoxUVs(geo);
}

function addPanel(parent, mat, w, h, d, x, y, z, bevel = 0.0022, name = '') {
	const THREE = THREE_REF;
	const mesh = new THREE.Mesh(makeBeveledPanelGeo(w, h, d, bevel), mat);
	mesh.position.set(x, y, z);
	mesh.castShadow = true;
	mesh.receiveShadow = true;
	if (name) mesh.name = name;
	parent.add(mesh);
	return mesh;
}

function addStrut(parent, mat, p1, p2, rTop, rBot = rTop, radialSegs = 12, name = '') {
	const THREE = THREE_REF;
	const v1 = new THREE.Vector3(p1[0], p1[1], p1[2]);
	const v2 = new THREE.Vector3(p2[0], p2[1], p2[2]);
	const dir = new THREE.Vector3().subVectors(v2, v1);
	const len = dir.length();
	if (len < 0.002) return null;
	const geo = new THREE.CylinderGeometry(rTop, rBot, len, radialSegs);
	applyBoxUVs(geo);
	const mesh = new THREE.Mesh(geo, mat);
	mesh.position.copy(v1).add(v2).multiplyScalar(0.5);
	mesh.quaternion.setFromUnitVectors(new THREE.Vector3(0, 1, 0), dir.normalize());
	mesh.castShadow = true;
	mesh.receiveShadow = true;
	if (name) mesh.name = name;
	parent.add(mesh);
	return mesh;
}

/* ============================================================================
 * 5. HARDWARE, LEGS & ARCHITECTURAL DOOR CONSTRUCTORS
 * ========================================================================== */

function addLegs(root, bp, mats, W, D, legH) {
	if (legH <= 0.005 || bp.leg_style === 'none') return;
	const legMat = mats.accent;
	const style = bp.leg_style;
	const insetX = Math.min(0.065, W * 0.09);
	const insetZ = Math.min(0.055, D * 0.14);

	if (style === 'plinth') {
		addPanel(root, mats.primary, W - 0.025, legH, D - 0.035, 0, legH / 2, -0.006, 0.0015, 'plinth_base');
		return;
	}

	if (style === 'steel_frame') {
		const t = 0.022;
		const fx = W / 2 - 0.032;
		const fz = D / 2 - 0.032;
		// Two side rectangular frames + rear/center stretcher
		for (const sx of [-fx, fx]) {
			addPanel(root, legMat, t, legH, t, sx, legH / 2, fz, 0.001);
			addPanel(root, legMat, t, legH, t, sx, legH / 2, -fz, 0.001);
			addPanel(root, legMat, t, t, fz * 2, sx, t / 2 + 0.004, 0, 0.001);
			addPanel(root, legMat, t, t, fz * 2, sx, legH - t / 2, 0, 0.001);
		}
		addPanel(root, legMat, fx * 2, t, t, 0, legH - t / 2, fz, 0.001);
		addPanel(root, legMat, fx * 2, t, t, 0, legH - t / 2, -fz, 0.001);
		addPanel(root, legMat, fx * 2, t * 0.85, t * 0.85, 0, Math.min(0.055, legH * 0.36), -fz * 0.45, 0.001);
		return;
	}

	if (style === 'a_frame') {
		const topX = W / 2 - 0.055;
		const botX = W / 2 - 0.022;
		const topZ = D / 2 - 0.05;
		const botZ = D / 2 - 0.02;
		const rTop = 0.021;
		const rBot = 0.015;
		for (const side of [-1, 1]) {
			addStrut(root, legMat, [side * topX, legH, topZ],  [side * botX, 0, botZ],  rTop, rBot, 4);
			addStrut(root, legMat, [side * topX, legH, -topZ], [side * botX, 0, -botZ], rTop, rBot, 4);
			addStrut(root, legMat, [side * (topX * 0.55 + botX * 0.45), legH * 0.44, topZ * 0.55 + botZ * 0.45],
				[side * (topX * 0.55 + botX * 0.45), legH * 0.44, -(topZ * 0.55 + botZ * 0.45)], 0.012, 0.012, 4);
		}
		// Longitudinal apron bar under chassis
		addPanel(root, legMat, topX * 2, 0.026, 0.024, 0, legH - 0.013, topZ * 0.72, 0.001);
		addPanel(root, legMat, topX * 2, 0.026, 0.024, 0, legH - 0.013, -topZ * 0.72, 0.001);
		return;
	}

	// tapered_square / tapered_round Scandinavian splayed legs
	const isRound = style === 'tapered_round';
	const segs = isRound ? 16 : 4;
	const splayX = 0.026;
	const splayZ = 0.016;
	const corners = [
		[-1, -1], [1, -1], [-1, 1], [1, 1],
	];
	for (const [sx, sz] of corners) {
		const tx = sx * (W / 2 - insetX);
		const tz = sz * (D / 2 - insetZ);
		const bx = tx + sx * splayX;
		const bz = tz + sz * splayZ;
		const legMesh = addStrut(root, legMat, [tx, legH, tz], [bx, 0, bz], 0.021, 0.013, segs);
		if (legMesh && !isRound) {
			legMesh.rotateY(Math.PI / 4);
		}
		// Protective floor glider foot pad
		addStrut(root, mats.darkMetal, [bx, 0.006, bz], [bx, 0, bz], 0.013, 0.013, segs);
	}
	// Extra center support leg for wide cabinets >= 135cm
	if (W >= 1.35) {
		addStrut(root, legMat, [0, legH, 0], [0, 0, 0], 0.018, 0.013, segs);
	}
}

function addHandleToPanel(parent, bp, mats, w, h, d, handleX, handleY, isHorizontal = false) {
	const style = bp.handle_style;
	if (!style || style === 'none') return;
	const hMat = mats.handle;
	const frontZ = d / 2;

	if (style === 'recessed') {
		const rw = isHorizontal ? Math.min(0.11, w * 0.32) : 0.022;
		const rh = isHorizontal ? 0.018 : Math.min(0.11, h * 0.16);
		addPanel(parent, mats.darkMetal, rw, rh, 0.004, handleX, handleY, frontZ + 0.0005, 0.0005);
		return;
	}

	if (style === 'knob') {
		addStrut(parent, hMat, [handleX, handleY, frontZ], [handleX, handleY, frontZ + 0.014], 0.006, 0.006, 12);
		addStrut(parent, hMat, [handleX, handleY, frontZ + 0.013], [handleX, handleY, frontZ + 0.024], 0.015, 0.012, 16);
		return;
	}

	if (style === 'wood_block') {
		const bw = isHorizontal ? 0.09 : 0.026;
		const bh = isHorizontal ? 0.026 : 0.095;
		addPanel(parent, hMat, bw, bh, 0.018, handleX, handleY, frontZ + 0.009, 0.0025);
		return;
	}

	if (style === 'cup') {
		const cw = 0.072;
		const ch = 0.028;
		addPanel(parent, hMat, cw, ch, 0.016, handleX, handleY, frontZ + 0.008, 0.004);
		addPanel(parent, mats.darkMetal, cw * 0.78, ch * 0.45, 0.005, handleX, handleY - 0.005, frontZ + 0.012, 0.001);
		return;
	}

	if (style === 'curved_bow') {
		const len = isHorizontal ? Math.min(0.15, w * 0.34) : Math.min(0.16, h * 0.22);
		const stand = 0.022;
		if (isHorizontal) {
			addStrut(parent, hMat, [handleX - len / 2, handleY, frontZ], [handleX - len / 2, handleY, frontZ + stand], 0.0045, 0.0045, 10);
			addStrut(parent, hMat, [handleX + len / 2, handleY, frontZ], [handleX + len / 2, handleY, frontZ + stand], 0.0045, 0.0045, 10);
			addStrut(parent, hMat, [handleX - len / 2, handleY, frontZ + stand], [handleX, handleY, frontZ + stand + 0.007], 0.0055, 0.0055, 10);
			addStrut(parent, hMat, [handleX, handleY, frontZ + stand + 0.007], [handleX + len / 2, handleY, frontZ + stand], 0.0055, 0.0055, 10);
		} else {
			addStrut(parent, hMat, [handleX, handleY - len / 2, frontZ], [handleX, handleY - len / 2, frontZ + stand], 0.0045, 0.0045, 10);
			addStrut(parent, hMat, [handleX, handleY + len / 2, frontZ], [handleX, handleY + len / 2, frontZ + stand], 0.0045, 0.0045, 10);
			addStrut(parent, hMat, [handleX, handleY - len / 2, frontZ + stand], [handleX, handleY, frontZ + stand + 0.007], 0.0055, 0.0055, 10);
			addStrut(parent, hMat, [handleX, handleY, frontZ + stand + 0.007], [handleX, handleY + len / 2, frontZ + stand], 0.0055, 0.0055, 10);
		}
		return;
	}

	// Default: sleek architectural U-bar pull
	const len = isHorizontal ? Math.min(0.16, w * 0.36) : Math.min(0.17, h * 0.24);
	const stand = 0.022;
	if (isHorizontal) {
		addPanel(parent, hMat, 0.009, 0.009, stand, handleX - len * 0.38, handleY, frontZ + stand / 2, 0.001);
		addPanel(parent, hMat, 0.009, 0.009, stand, handleX + len * 0.38, handleY, frontZ + stand / 2, 0.001);
		addPanel(parent, hMat, len, 0.010, 0.009, handleX, handleY, frontZ + stand, 0.0015);
	} else {
		addPanel(parent, hMat, 0.009, 0.009, stand, handleX, handleY - len * 0.38, frontZ + stand / 2, 0.001);
		addPanel(parent, hMat, 0.009, 0.009, stand, handleX, handleY + len * 0.38, frontZ + stand / 2, 0.001);
		addPanel(parent, hMat, 0.010, len, 0.009, handleX, handleY, frontZ + stand, 0.0015);
	}
}

function addKeyholeLock(parent, mats, x, y, frontZ) {
	addStrut(parent, mats.chrome, [x, y, frontZ], [x, y, frontZ + 0.004], 0.011, 0.011, 14);
	addPanel(parent, mats.darkMetal, 0.003, 0.009, 0.003, x, y, frontZ + 0.0035, 0.0004);
}

function addDoorVisuals(doorGroup, bp, mats, w, h, d, cx, hingeSide, idx) {
	const style = bp.door_style;
	const frontMat = mats.secondary;
	const frameW = Math.min(0.052, w * 0.16);
	const innerW = Math.max(0.04, w - 2 * frameW);
	const innerH = Math.max(0.04, h - 2 * frameW);

	if (style === 'open_louver') {
		// Authentic perimeter stiles/rails + real angled horizontal slats with gaps
		addPanel(doorGroup, frontMat, frameW, h, d, cx - w / 2 + frameW / 2, 0, 0, 0.0018);
		addPanel(doorGroup, frontMat, frameW, h, d, cx + w / 2 - frameW / 2, 0, 0, 0.0018);
		addPanel(doorGroup, frontMat, innerW, frameW, d, cx, h / 2 - frameW / 2, 0, 0.0018);
		addPanel(doorGroup, frontMat, innerW, frameW, d, cx, -h / 2 + frameW / 2, 0, 0.0018);
		const slatPitch = 0.036;
		const slatCount = Math.max(5, Math.min(24, Math.floor(innerH / slatPitch)));
		const step = innerH / slatCount;
		for (let i = 0; i < slatCount; i++) {
			const sy = -innerH / 2 + (i + 0.5) * step;
			const slat = addPanel(doorGroup, frontMat, innerW + 0.004, step * 0.62, d * 0.55, cx, sy, 0.001, 0.001);
			slat.rotation.x = 0.42;
		}
	} else if (style === 'vent_slot') {
		// Solid lower door + top perimeter rail + crisp cut-through vertical air vents
		const ventH = Math.min(0.19, h * 0.24);
		const topRail = 0.038;
		const solidH = Math.max(0.08, h - ventH - topRail);
		addPanel(doorGroup, frontMat, w, solidH, d, cx, -h / 2 + solidH / 2, 0, 0.002);
		addPanel(doorGroup, frontMat, w, topRail, d, cx, h / 2 - topRail / 2, 0, 0.002);
		const ventCy = h / 2 - topRail - ventH / 2;
		const slots = Math.max(3, Math.min(7, Math.floor(w / 0.068)));
		const sideStile = Math.min(0.044, w * 0.14);
		addPanel(doorGroup, frontMat, sideStile, ventH, d, cx - w / 2 + sideStile / 2, ventCy, 0, 0.0015);
		addPanel(doorGroup, frontMat, sideStile, ventH, d, cx + w / 2 - sideStile / 2, ventCy, 0, 0.0015);
		const span = w - 2 * sideStile;
		const barStep = span / (slots + 1);
		for (let i = 1; i <= slots; i++) {
			const bx = cx - span / 2 + i * barStep;
			addPanel(doorGroup, frontMat, barStep * 0.42, ventH + 0.002, d * 0.88, bx, ventCy, 0, 0.0012);
		}
	} else if (style === 'grooved') {
		// Solid beveled panel + 4 crisp recessed vertical groove lines
		addPanel(doorGroup, frontMat, w, h, d * 0.72, cx, 0, -d * 0.14, 0.0018);
		const strips = 5;
		const grooveW = 0.006;
		const stripW = (w - grooveW * (strips - 1)) / strips;
		for (let i = 0; i < strips; i++) {
			const sx = cx - w / 2 + stripW / 2 + i * (stripW + grooveW);
			addPanel(doorGroup, frontMat, stripW, h - 0.004, d * 0.34, sx, 0, d * 0.33, 0.0014);
		}
	} else if (style === 'glass_framed') {
		// 4-piece wood frame + inset transparent glass pane
		addPanel(doorGroup, frontMat, frameW, h, d, cx - w / 2 + frameW / 2, 0, 0, 0.0018);
		addPanel(doorGroup, frontMat, frameW, h, d, cx + w / 2 - frameW / 2, 0, 0, 0.0018);
		addPanel(doorGroup, frontMat, innerW, frameW, d, cx, h / 2 - frameW / 2, 0, 0.0018);
		addPanel(doorGroup, frontMat, innerW, frameW, d, cx, -h / 2 + frameW / 2, 0, 0.0018);
		addPanel(doorGroup, mats.glass, innerW + 0.006, innerH + 0.006, 0.005, cx, 0, 0, 0.0004, 'glass_pane');
	} else if (style === 'mirror') {
		// Slim perimeter frame + reflective silver mirror pane
		const mf = Math.min(0.032, w * 0.09);
		const miW = Math.max(0.04, w - 2 * mf);
		const miH = Math.max(0.04, h - 2 * mf);
		addPanel(doorGroup, frontMat, w, h, d * 0.72, cx, 0, -d * 0.14, 0.0018);
		addPanel(doorGroup, frontMat, mf, h, d * 0.32, cx - w / 2 + mf / 2, 0, d * 0.32, 0.0012);
		addPanel(doorGroup, frontMat, mf, h, d * 0.32, cx + w / 2 - mf / 2, 0, d * 0.32, 0.0012);
		addPanel(doorGroup, frontMat, miW, mf, d * 0.32, cx, h / 2 - mf / 2, d * 0.32, 0.0012);
		addPanel(doorGroup, frontMat, miW, mf, d * 0.32, cx, -h / 2 + mf / 2, d * 0.32, 0.0012);
		addPanel(doorGroup, mats.mirror, miW - 0.002, miH - 0.002, 0.005, cx, 0, d * 0.36, 0.0005, 'mirror_pane');
	} else if (style === 'x_brace' || style === 'barn_door') {
		// Recessed center slab + perimeter frame + true diagonal intersecting Farmhouse X-brace beams
		addPanel(doorGroup, frontMat, w - 0.006, h - 0.006, d * 0.52, cx, 0, -d * 0.22, 0.0015);
		addPanel(doorGroup, frontMat, frameW, h, d * 0.56, cx - w / 2 + frameW / 2, 0, d * 0.20, 0.0016);
		addPanel(doorGroup, frontMat, frameW, h, d * 0.56, cx + w / 2 - frameW / 2, 0, d * 0.20, 0.0016);
		addPanel(doorGroup, frontMat, innerW, frameW, d * 0.56, cx, h / 2 - frameW / 2, d * 0.20, 0.0016);
		addPanel(doorGroup, frontMat, innerW, frameW, d * 0.56, cx, -h / 2 + frameW / 2, d * 0.20, 0.0016);
		const diagLen = Math.hypot(innerW - 0.012, innerH - 0.012);
		const diagAngle = Math.atan2(innerH - 0.012, innerW - 0.012);
		const beamW = Math.min(0.042, innerW * 0.14);
		const b1 = addPanel(doorGroup, frontMat, diagLen, beamW, d * 0.42, cx, 0, d * 0.20, 0.0012);
		b1.rotation.z = diagAngle;
		const b2 = addPanel(doorGroup, frontMat, diagLen, beamW, d * 0.42, cx, 0, d * 0.23, 0.0012);
		b2.rotation.z = -diagAngle;
	} else if (style === 'quilted_weave') {
		// Zest signature: walnut perimeter frame + quilted charcoal & basketweave alternating inserts
		addPanel(doorGroup, mats.primary, frameW * 0.85, h, d, cx - w / 2 + frameW * 0.425, 0, 0, 0.0018);
		addPanel(doorGroup, mats.primary, frameW * 0.85, h, d, cx + w / 2 - frameW * 0.425, 0, 0, 0.0018);
		addPanel(doorGroup, mats.primary, w - frameW * 1.7, frameW * 0.85, d, cx, h / 2 - frameW * 0.425, 0, 0.0018);
		addPanel(doorGroup, mats.primary, w - frameW * 1.7, frameW * 0.85, d, cx, -h / 2 + frameW * 0.425, 0, 0.0018);
		const insertMat = idx % 2 === 0 ? mats.quilted : mats.weave;
		addPanel(doorGroup, insertMat, w - frameW * 1.72, h - frameW * 1.72, d * 0.72, cx, 0, 0.001, 0.0014);
	} else if (style === 'panel_recessed') {
		// Classic Shaker recessed panel door
		addPanel(doorGroup, frontMat, w - 0.006, h - 0.006, d * 0.56, cx, 0, -d * 0.20, 0.0014);
		addPanel(doorGroup, frontMat, frameW, h, d * 0.52, cx - w / 2 + frameW / 2, 0, d * 0.22, 0.0016);
		addPanel(doorGroup, frontMat, frameW, h, d * 0.52, cx + w / 2 - frameW / 2, 0, d * 0.22, 0.0016);
		addPanel(doorGroup, frontMat, innerW, frameW, d * 0.52, cx, h / 2 - frameW / 2, d * 0.22, 0.0016);
		addPanel(doorGroup, frontMat, innerW, frameW, d * 0.52, cx, -h / 2 + frameW / 2, d * 0.22, 0.0016);
	} else {
		// Clean flush beveled slab door
		addPanel(doorGroup, frontMat, w, h, d, cx, 0, 0, 0.0022);
	}

	// Concealed European cup hinges on back inner edge of hinged doors
	if (style !== 'barn_door' && hingeSide !== 0) {
		const hingeX = cx - hingeSide * (w / 2 - 0.022);
		for (const hy of [-h * 0.34, h * 0.34]) {
			addStrut(doorGroup, mats.chrome, [hingeX, hy, -d / 2], [hingeX, hy, -d / 2 - 0.006], 0.016, 0.016, 12);
		}
	}

	// Position handle relative to hinge edge
	const isHoriz = bp.handle_pos === 'top_bar' || bp.handle_style === 'cup';
	let hx = cx;
	let hy = 0;
	if (bp.handle_pos === 'center') {
		hx = cx;
		hy = 0;
	} else if (bp.handle_pos === 'top_bar') {
		hx = cx;
		hy = h / 2 - 0.036;
	} else {
		const edgeOffset = Math.max(0.032, w / 2 - 0.044);
		hx = hingeSide === 0 ? cx + edgeOffset : cx + hingeSide * edgeOffset;
		hy = bp.handle_pos === 'edge_top' ? Math.min(h / 2 - 0.11, h * 0.32) : 0;
	}
	addHandleToPanel(doorGroup, bp, mats, w, h, d, hx, hy, isHoriz);

	// Optional keyhole lock near handle
	if (bp.has_lock && idx === 0) {
		addKeyholeLock(doorGroup, mats, hx, hy + (hy > 0 ? -0.10 : 0.10), d / 2);
	}
}

/* ============================================================================
 * 6. FULL PRODUCT MODEL COMPILER (ALL CABINETS + BOOKCASES + GENERIC FURNITURE)
 * ========================================================================== */

function buildMaterialBundle(THREE, bp, textureCache) {
	const getMat = (presetKey, customHex = '') => {
		const spec = MATERIAL_PRESETS[presetKey] || MATERIAL_PRESETS.oak_natural;
		const cacheKey = `${presetKey}|${customHex || ''}`;
		let pair = textureCache.get(cacheKey);
		if (!pair) {
			pair = createProceduralTexturePair(THREE, spec, customHex);
			textureCache.set(cacheKey, pair);
		}
		const mat = new THREE.MeshStandardMaterial({
			name: `mat_${presetKey}${customHex ? '_' + customHex.slice(1) : ''}`,
			map: pair.map,
			normalMap: pair.normalMap,
			normalScale: new THREE.Vector2(spec.kind === 'paint' ? 0.22 : 0.65, spec.kind === 'paint' ? 0.22 : 0.65),
			roughness: spec.roughness,
			metalness: spec.metalness,
		});
		mat.userData.albedoCanvas = pair.albedoCanvas;
		mat.userData.presetKey = presetKey;
		return mat;
	};

	const useHex = Boolean(bp.use_custom_hex);
	const handlePreset = HANDLE_MATERIAL_MAP[bp.handle_mat] || 'metal_black_steel';

	const glass = new THREE.MeshStandardMaterial({
		name: 'mat_clear_glass',
		color: new THREE.Color('#dff2f6'),
		transparent: true,
		opacity: 0.24,
		roughness: 0.06,
		metalness: 0.12,
		side: THREE.DoubleSide,
		depthWrite: false,
	});
	const mirror = new THREE.MeshStandardMaterial({
		name: 'mat_silver_mirror',
		color: new THREE.Color('#e6ebf0'),
		roughness: 0.04,
		metalness: 0.96,
	});

	return {
		primary:   getMat(bp.primary_preset, useHex ? bp.primary_hex : ''),
		secondary: getMat(bp.secondary_preset, useHex ? bp.secondary_hex : ''),
		top:       getMat(bp.top_preset || bp.primary_preset, useHex ? bp.top_hex : ''),
		accent:    getMat(bp.accent_preset, useHex ? bp.accent_hex : ''),
		interior:  getMat(bp.interior_preset, useHex ? bp.interior_hex : ''),
		handle:    getMat(handlePreset),
		darkMetal: getMat('metal_dark_iron'),
		chrome:    getMat('metal_chrome'),
		quilted:   getMat('fabric_charcoal_quilted'),
		weave:     getMat('wood_basketweave'),
		glass,
		mirror,
	};
}

function buildCabinetModel(THREE, bp, mats) {
	const root = new THREE.Group();
	root.name = 'DeSpace_Product_Root';
	const interactiveParts = [];

	const W = Math.max(0.30, Number(bp.width) / 100);
	const D = Math.max(0.22, Number(bp.depth) / 100);
	const H = Math.max(0.35, Number(bp.height) / 100);
	const legH = bp.leg_style === 'none' ? 0 : Math.min(H * 0.35, Math.max(0, Number(bp.leg_h) / 100));
	const bodyH = Math.max(0.24, H - legH);
	const t = 0.018;
	const topT = bp.thick_top ? 0.030 : t;
	const topOverhang = bp.thick_top ? 0.016 : 0;
	const backT = 0.008;
	const doorT = 0.018;

	// 1. Legs / Plinth
	addLegs(root, bp, mats, W, D, legH);

	// 2. Outer Carcass (Bottom, Top, Left, Right, Back)
	const bodyBottomY = legH;
	const innerW = W - 2 * t;
	const innerH = bodyH - t - topT;
	const innerD = D - backT - doorT;
	const innerCenterY = bodyBottomY + t + innerH / 2;

	addPanel(root, mats.primary, W, t, D - doorT * 0.5, 0, bodyBottomY + t / 2, -doorT * 0.25, 0.002, 'bottom_panel');
	addPanel(root, mats.top, W + topOverhang * 2, topT, D + topOverhang, 0, H - topT / 2, topOverhang * 0.2, 0.0028, 'top_panel');
	addPanel(root, mats.primary, t, innerH, D - doorT * 0.5, -W / 2 + t / 2, innerCenterY, -doorT * 0.25, 0.002, 'left_panel');
	addPanel(root, mats.primary, t, innerH, D - doorT * 0.5,  W / 2 - t / 2, innerCenterY, -doorT * 0.25, 0.002, 'right_panel');
	addPanel(root, mats.interior, innerW + 0.004, innerH + 0.004, backT, 0, innerCenterY, -D / 2 + backT / 2, 0.001, 'back_panel');

	// Special Mode A: Aura Asymmetric Open Bookcase
	if (bp.asymmetric_shelves && bp.archetype === 'bookcase') {
		const levels = Math.max(3, Math.min(6, Number(bp.shelves) || 5));
		const bayH = innerH / levels;
		for (let i = 1; i < levels; i++) {
			const sy = bodyBottomY + t + i * bayH;
			addPanel(root, mats.primary, innerW, t, innerD, 0, sy, -doorT * 0.25, 0.002, `shelf_${i}`);
		}
		for (let r = 0; r < levels; r++) {
			const ry = bodyBottomY + t + (r + 0.5) * bayH;
			const frac = r % 2 === 0 ? -0.18 : 0.20;
			addPanel(root, mats.primary, t, bayH - t, innerD * 0.96, innerW * frac, ry, -doorT * 0.25, 0.0018, `divider_${r}`);
			if (W > 0.95) {
				const frac2 = r % 2 === 0 ? 0.28 : -0.26;
				addPanel(root, mats.primary, t, bayH - t, innerD * 0.96, innerW * frac2, ry, -doorT * 0.25, 0.0018, `divider_b_${r}`);
			}
		}
		return { root, interactiveParts };
	}

	// Special Mode B: Shelvo 3×2 Glass Cubby Bookcase
	if (bp.glass_cubbies && bp.archetype === 'bookcase') {
		const rows = 3;
		const cols = 2;
		const rowH = innerH / rows;
		const colW = innerW / cols;
		addPanel(root, mats.interior, t, innerH, innerD, 0, innerCenterY, -doorT * 0.25, 0.0015, 'center_divider');
		for (let r = 1; r < rows; r++) {
			const sy = bodyBottomY + t + r * rowH;
			addPanel(root, mats.interior, innerW, t, innerD, 0, sy, -doorT * 0.25, 0.0015, `shelf_row_${r}`);
		}
		const doorZ = D / 2 - doorT / 2;
		let doorIdx = 0;
		for (let r = 0; r < rows; r++) {
			const cy = bodyBottomY + t + (r + 0.5) * rowH;
			for (let c = 0; c < cols; c++) {
				doorIdx++;
				const dw = colW - 0.006;
				const dh = rowH - 0.008;
				const hingeLeft = c === 0;
				const hingeX = hingeLeft ? -W / 2 + t + 0.003 : W / 2 - t - 0.003;
				const pivot = new THREE.Group();
				pivot.name = `glass_door_${doorIdx}`;
				pivot.position.set(hingeX, cy, doorZ);
				const localCx = hingeLeft ? dw / 2 : -dw / 2;
				const bpGlass = { ...bp, door_style: 'glass_framed' };
				addDoorVisuals(pivot, bpGlass, mats, dw, dh, doorT, localCx, hingeLeft ? 1 : -1, doorIdx - 1);
				pivot.userData = {
					despaceInteractive: true,
					type: 'hinge_door',
					label: `Cánh kính ${r + 1}-${c + 1}`,
					axis: 'y',
					openValue: hingeLeft ? -1.42 : 1.42,
					baseTranslation: [pivot.position.x, pivot.position.y, pivot.position.z],
				};
				root.add(pivot);
				interactiveParts.push(pivot);
			}
		}
		return { root, interactiveParts };
	}

	// Standard Modular Zone Layout: Optional Top Open Niche + Optional External Top/Bottom Drawers + Main Door Zone
	let zoneBottomY = bodyBottomY + t;
	let zoneTopY = H - topT;
	const drawersCount = Math.max(0, Math.min(4, Number(bp.drawers) || 0));
	const doorsCount = Math.max(0, Math.min(4, Number(bp.doors) || 0));
	const shelvesCount = Math.max(1, Math.min(7, Number(bp.shelves) || 4));
	const doorZ = D / 2 - doorT / 2;

	// Optional Open Top Niche
	if (bp.open_top_niche && innerH > 0.45) {
		const nicheH = Math.min(0.22, innerH * 0.24);
		const shelfY = zoneTopY - nicheH;
		addPanel(root, mats.primary, innerW, t, innerD, 0, shelfY, -doorT * 0.25, 0.002, 'top_niche_shelf');
		zoneTopY = shelfY - t / 2;
	}

	// Optional External Drawers (placed at top for cabinets/shoe cabinets, bottom for wardrobes)
	if (drawersCount > 0 && (bp.external_drawer || doorsCount === 0)) {
		const isWardrobe = bp.archetype === 'wardrobe';
		const drawerRows = drawersCount <= 2 ? 1 : 2;
		const drawerCols = drawersCount <= 2 ? drawersCount : Math.ceil(drawersCount / 2);
		const singleDrawerH = Math.min(0.18, Math.max(0.11, innerH * 0.16));
		const totalDrawerH = singleDrawerH * drawerRows;

		let startY;
		if (isWardrobe) {
			startY = zoneBottomY;
			addPanel(root, mats.primary, innerW, t, innerD, 0, zoneBottomY + totalDrawerH + t / 2, -doorT * 0.25, 0.0018, 'drawer_sep');
			zoneBottomY += totalDrawerH + t;
		} else {
			startY = zoneTopY - totalDrawerH;
			addPanel(root, mats.primary, innerW, t, innerD, 0, startY - t / 2, -doorT * 0.25, 0.0018, 'drawer_sep');
			zoneTopY = startY - t;
		}

		const drwW = (innerW - (drawerCols - 1) * 0.006) / drawerCols;
		let dNum = 0;
		for (let r = 0; r < drawerRows; r++) {
			for (let c = 0; c < drawerCols && dNum < drawersCount; c++) {
				dNum++;
				const dx = -innerW / 2 + drwW / 2 + c * (drwW + 0.006);
				const dy = startY + (r + 0.5) * singleDrawerH;
				const drwGroup = new THREE.Group();
				drwGroup.name = `drawer_${dNum}`;
				drwGroup.position.set(dx, dy, doorZ);
				// Drawer Face
				addPanel(drwGroup, mats.secondary, drwW - 0.004, singleDrawerH - 0.006, doorT, 0, 0, 0, 0.002);
				// Drawer Box (visible when slid open!)
				const boxD = Math.max(0.14, innerD - 0.04);
				const boxH = Math.max(0.06, singleDrawerH - 0.032);
				addPanel(drwGroup, mats.interior, drwW - 0.028, 0.012, boxD, 0, -boxH / 2 + 0.006, -doorT / 2 - boxD / 2, 0.001);
				addPanel(drwGroup, mats.interior, 0.012, boxH, boxD, -(drwW - 0.028) / 2 + 0.006, 0, -doorT / 2 - boxD / 2, 0.001);
				addPanel(drwGroup, mats.interior, 0.012, boxH, boxD,  (drwW - 0.028) / 2 - 0.006, 0, -doorT / 2 - boxD / 2, 0.001);
				addPanel(drwGroup, mats.interior, drwW - 0.052, boxH, 0.012, 0, 0, -doorT / 2 - boxD + 0.006, 0.001);
				// Metallic side runners
				addPanel(drwGroup, mats.chrome, 0.004, 0.016, boxD * 0.88, -(drwW - 0.022) / 2, -0.01, -doorT / 2 - boxD / 2, 0.0005);
				addPanel(drwGroup, mats.chrome, 0.004, 0.016, boxD * 0.88,  (drwW - 0.022) / 2, -0.01, -doorT / 2 - boxD / 2, 0.0005);
				// Drawer Handle
				addHandleToPanel(drwGroup, bp, mats, drwW, singleDrawerH, doorT, 0, 0, true);

				drwGroup.userData = {
					despaceInteractive: true,
					type: 'drawer',
					label: `Ngăn kéo ${dNum}`,
					axis: 'z',
					openValue: Math.min(0.26, boxD * 0.72),
					baseTranslation: [drwGroup.position.x, drwGroup.position.y, drwGroup.position.z],
				};
				root.add(drwGroup);
				interactiveParts.push(drwGroup);
			}
		}
	}

	const mainH = Math.max(0.18, zoneTopY - zoneBottomY);
	const mainCenterY = zoneBottomY + mainH / 2;

	// Interior Structure: Wardrobe hanging rod OR Adjustable Shelves
	if (bp.archetype === 'wardrobe') {
		const topShelfY = zoneTopY - Math.min(0.32, mainH * 0.20);
		addPanel(root, mats.interior, innerW, t, innerD, 0, topShelfY, -doorT * 0.25, 0.0015, 'wardrobe_top_shelf');
		const rodY = topShelfY - 0.085;
		addStrut(root, mats.chrome, [-innerW / 2 + 0.01, rodY, -0.01], [innerW / 2 - 0.01, rodY, -0.01], 0.012, 0.012, 16, 'hanging_rod');
		// Optional lower shelf
		if (shelvesCount >= 2) {
			addPanel(root, mats.interior, innerW, t, innerD, 0, zoneBottomY + mainH * 0.24, -doorT * 0.25, 0.0015, 'wardrobe_low_shelf');
		}
	} else {
		const nShelves = Math.max(1, shelvesCount - 1);
		for (let i = 1; i <= nShelves; i++) {
			const sy = zoneBottomY + (mainH * i) / (nShelves + 1);
			addPanel(root, mats.interior, innerW - 0.004, t * 0.88, innerD - 0.012, 0, sy, -doorT * 0.35, 0.0012, `interior_shelf_${i}`);
		}
	}

	// Optional Center Vertical Dividers when open_center_niche or >= 3 doors
	const hasCenterNiche = Boolean(bp.open_center_niche) && !bp.has_sliding_door && doorsCount >= 2 && W >= 0.85;
	if (hasCenterNiche) {
		const nicheW = innerW * 0.30;
		const sideW = (innerW - nicheW - 2 * t) / 2;
		addPanel(root, mats.primary, t, mainH, innerD, -nicheW / 2 - t / 2, mainCenterY, -doorT * 0.25, 0.0016, 'niche_div_l');
		addPanel(root, mats.primary, t, mainH, innerD,  nicheW / 2 + t / 2, mainCenterY, -doorT * 0.25, 0.0016, 'niche_div_r');

		// Left & Right Doors flanking the open center niche
		const leftPivot = new THREE.Group();
		leftPivot.name = 'door_left';
		leftPivot.position.set(-W / 2 + t, mainCenterY, doorZ);
		addDoorVisuals(leftPivot, bp, mats, sideW - 0.004, mainH - 0.006, doorT, (sideW - 0.004) / 2, 1, 0);
		leftPivot.userData = {
			despaceInteractive: true, type: 'hinge_door', label: 'Cánh trái',
			axis: 'y', openValue: -1.48, baseTranslation: [leftPivot.position.x, leftPivot.position.y, leftPivot.position.z],
		};
		root.add(leftPivot);
		interactiveParts.push(leftPivot);

		const rightPivot = new THREE.Group();
		rightPivot.name = 'door_right';
		rightPivot.position.set(W / 2 - t, mainCenterY, doorZ);
		addDoorVisuals(rightPivot, bp, mats, sideW - 0.004, mainH - 0.006, doorT, -(sideW - 0.004) / 2, -1, 1);
		rightPivot.userData = {
			despaceInteractive: true, type: 'hinge_door', label: 'Cánh phải',
			axis: 'y', openValue: 1.48, baseTranslation: [rightPivot.position.x, rightPivot.position.y, rightPivot.position.z],
		};
		root.add(rightPivot);
		interactiveParts.push(rightPivot);
		return { root, interactiveParts };
	}

	// Sliding Barn Door Mode (Avenbury style)
	if (bp.has_sliding_door || bp.door_style === 'barn_door') {
		const trackY = zoneTopY + 0.010;
		const trackZ = D / 2 + 0.018;
		// Iron Sliding Rail + Standoff Bolts
		addPanel(root, mats.darkMetal, W + 0.04, 0.026, 0.008, 0, trackY, trackZ, 0.001, 'barn_rail');
		for (const bx of [-W * 0.44, -W * 0.15, W * 0.15, W * 0.44]) {
			addStrut(root, mats.darkMetal, [bx, trackY, D / 2], [bx, trackY, trackZ + 0.006], 0.008, 0.008, 10);
		}
		// Center vertical divider inside carcass
		addPanel(root, mats.primary, t, mainH, innerD, 0, mainCenterY, -doorT * 0.25, 0.0015, 'center_div');

		const slideW = W * 0.49;
		const slideH = mainH - 0.004;
		const slideGroup = new THREE.Group();
		slideGroup.name = 'slide_door_1';
		slideGroup.position.set(-W * 0.24, mainCenterY, D / 2 + 0.008);
		const bpBarn = { ...bp, door_style: bp.door_style === 'flat' ? 'barn_door' : bp.door_style };
		addDoorVisuals(slideGroup, bpBarn, mats, slideW, slideH, doorT, 0, 0, 0);

		// Top J-Strap Iron Hangers + Circular Rollers riding on track
		for (const sx of [-slideW * 0.34, slideW * 0.34]) {
			addPanel(slideGroup, mats.darkMetal, 0.028, 0.135, 0.006, sx, slideH / 2 - 0.032, doorT / 2 + 0.004, 0.001);
			addStrut(slideGroup, mats.darkMetal, [sx, slideH / 2 + 0.022, 0.002], [sx, slideH / 2 + 0.022, 0.016], 0.022, 0.022, 16);
		}

		slideGroup.userData = {
			despaceInteractive: true,
			type: 'slide_door',
			label: 'Cửa lùa Barn Door',
			axis: 'x',
			openValue: W * 0.47,
			baseTranslation: [slideGroup.position.x, slideGroup.position.y, slideGroup.position.z],
		};
		root.add(slideGroup);
		interactiveParts.push(slideGroup);
		return { root, interactiveParts };
	}

	// Standard 1–4 Hinged Doors
	if (doorsCount > 0) {
		const gap = 0.005;
		const eachW = (innerW - gap * (doorsCount - 1)) / doorsCount;
		for (let i = 0; i < doorsCount; i++) {
			const bayLeftX = -innerW / 2 + i * (eachW + gap);
			// Right-half doors hinge on right; left-half doors hinge on left
			const hingeRight = (doorsCount === 2 && i === 1) || (doorsCount >= 3 && i >= Math.ceil(doorsCount / 2));
			const hingeX = hingeRight ? bayLeftX + eachW : bayLeftX;
			const localCx = hingeRight ? -eachW / 2 : eachW / 2;
			const pivot = new THREE.Group();
			pivot.name = `door_${i + 1}`;
			pivot.position.set(hingeX, mainCenterY, doorZ);
			addDoorVisuals(pivot, bp, mats, eachW, mainH - 0.006, doorT, localCx, hingeRight ? -1 : 1, i);
			pivot.userData = {
				despaceInteractive: true,
				type: 'hinge_door',
				label: doorsCount === 1 ? 'Cánh cửa' : (doorsCount === 2 ? (i === 0 ? 'Cánh trái' : 'Cánh phải') : `Cánh cửa ${i + 1}`),
				axis: 'y',
				openValue: hingeRight ? 1.48 : -1.48,
				baseTranslation: [pivot.position.x, pivot.position.y, pivot.position.z],
			};
			root.add(pivot);
			interactiveParts.push(pivot);

			// Add vertical interior divider between bays for 3-4 door wide cabinets
			if (doorsCount >= 3 && i > 0 && i < doorsCount) {
				addPanel(root, mats.interior, t * 0.85, mainH, innerD - 0.015, bayLeftX - gap / 2, mainCenterY, -doorT * 0.35, 0.001);
			}
		}
	}

	return { root, interactiveParts };
}

function buildGenericArchetype(THREE, bp, mats) {
	const root = new THREE.Group();
	root.name = 'DeSpace_Product_Root';
	const interactiveParts = [];
	const W = Math.max(0.35, Number(bp.width) / 100);
	const D = Math.max(0.30, Number(bp.depth) / 100);
	const H = Math.max(0.35, Number(bp.height) / 100);
	const legH = Math.min(H * 0.45, Math.max(0.06, Number(bp.leg_h) / 100));

	if (bp.archetype === 'table') {
		const topT = 0.036;
		addPanel(root, mats.top, W, topT, D, 0, H - topT / 2, 0, 0.004, 'table_top');
		addPanel(root, mats.primary, W - 0.14, 0.055, D - 0.14, 0, H - topT - 0.028, 0, 0.002, 'table_apron');
		addLegs(root, { ...bp, leg_style: bp.leg_style === 'plinth' || bp.leg_style === 'none' ? 'tapered_square' : bp.leg_style }, mats, W, D, H - topT);
		return { root, interactiveParts };
	}

	if (bp.archetype === 'sofa' || bp.archetype === 'chair') {
		const isChair = bp.archetype === 'chair';
		const armW = isChair ? 0.09 : 0.16;
		const seatH = Math.min(0.45, H * 0.50);
		const baseH = 0.12;
		const cushH = Math.max(0.11, seatH - legH - baseH);
		addLegs(root, bp, mats, W, D, legH);
		addPanel(root, mats.primary, W, baseH, D, 0, legH + baseH / 2, 0, 0.008, 'seat_base');
		addPanel(root, mats.primary, armW, H * 0.44, D, -W / 2 + armW / 2, legH + baseH + H * 0.22, 0, 0.012, 'arm_left');
		addPanel(root, mats.primary, armW, H * 0.44, D,  W / 2 - armW / 2, legH + baseH + H * 0.22, 0, 0.012, 'arm_right');
		addPanel(root, mats.primary, W, H - legH - baseH, 0.18, 0, legH + baseH + (H - legH - baseH) / 2, -D / 2 + 0.09, 0.014, 'backrest');
		const seats = isChair ? 1 : Math.max(2, Math.min(3, Math.round(W / 0.72)));
		const sw = (W - 2 * armW - 0.02) / seats;
		for (let i = 0; i < seats; i++) {
			const sx = -(W - 2 * armW) / 2 + sw / 2 + i * sw + 0.01;
			addPanel(root, mats.secondary, sw - 0.012, cushH, D - 0.18, sx, legH + baseH + cushH / 2, 0.06, 0.016, `seat_cushion_${i}`);
			addPanel(root, mats.secondary, sw - 0.018, (H - seatH) * 0.85, 0.15, sx, seatH + (H - seatH) * 0.42, -D / 2 + 0.23, 0.018, `back_cushion_${i}`);
		}
		return { root, interactiveParts };
	}

	if (bp.archetype === 'bed') {
		const frameH = 0.26;
		addLegs(root, bp, mats, W, D, legH);
		addPanel(root, mats.primary, W, frameH, D, 0, legH + frameH / 2, 0, 0.004, 'bed_frame');
		addPanel(root, mats.primary, W + 0.04, H - legH, 0.08, 0, legH + (H - legH) / 2, -D / 2 + 0.04, 0.008, 'headboard');
		addPanel(root, mats.secondary, W - 0.08, 0.22, D - 0.14, 0, legH + frameH + 0.08, 0.04, 0.016, 'mattress');
		addPanel(root, mats.interior, W * 0.36, 0.11, 0.42, -W * 0.22, legH + frameH + 0.23, -D / 2 + 0.32, 0.018, 'pillow_l');
		addPanel(root, mats.interior, W * 0.36, 0.11, 0.42,  W * 0.22, legH + frameH + 0.23, -D / 2 + 0.32, 0.018, 'pillow_r');
		return { root, interactiveParts };
	}

	// Lamp
	const baseR = Math.min(0.22, W * 0.42);
	addStrut(root, mats.accent, [0, 0, 0], [0, 0.03, 0], baseR, baseR * 1.05, 24, 'lamp_base');
	addStrut(root, mats.handle, [0, 0.03, 0], [0, H * 0.72, 0], 0.014, 0.018, 16, 'lamp_stem');
	addStrut(root, mats.secondary, [0, H * 0.66, 0], [0, H, 0], baseR * 0.78, baseR * 1.15, 24, 'lamp_shade');
	return { root, interactiveParts };
}

function buildProductScene(THREE, bp, textureCache) {
	THREE_REF = THREE;
	const mats = buildMaterialBundle(THREE, bp, textureCache);
	const isCasework = ['shoe_cabinet', 'cabinet', 'wardrobe', 'bookcase'].includes(bp.archetype);
	return isCasework ? buildCabinetModel(THREE, bp, mats) : buildGenericArchetype(THREE, bp, mats);
}

/* ============================================================================
 * 7. GLB ANIMATION CLIP + PURE-JS 64-BYTE ALIGNED APPLE AR (.USDZ) PACKER
 * ========================================================================== */

function buildOpenAllAnimationClip(THREE, interactiveParts) {
	const tracks = [];
	const duration = 1.2;

	for (const part of interactiveParts) {
		const u = part.userData || {};
		if (!u.despaceInteractive || !part.name) continue;
		const base = u.baseTranslation || [part.position.x, part.position.y, part.position.z];

		if (u.type === 'hinge_door') {
			const q0 = new THREE.Quaternion();
			const q1 = new THREE.Quaternion().setFromAxisAngle(new THREE.Vector3(0, 1, 0), Number(u.openValue || 1.45));
			tracks.push(new THREE.QuaternionKeyframeTrack(
				`${part.name}.quaternion`,
				[0, duration],
				[q0.x, q0.y, q0.z, q0.w, q1.x, q1.y, q1.z, q1.w]
			));
		} else if (u.type === 'drawer' || u.type === 'slide_door') {
			const end = [...base];
			if (u.axis === 'x') end[0] += Number(u.openValue || 0.35);
			else if (u.axis === 'y') end[1] += Number(u.openValue || 0.2);
			else end[2] += Number(u.openValue || 0.22);
			tracks.push(new THREE.VectorKeyframeTrack(
				`${part.name}.position`,
				[0, duration],
				[base[0], base[1], base[2], end[0], end[1], end[2]]
			));
		}
	}

	return tracks.length ? new THREE.AnimationClip('DeSpace_OpenAll', duration, tracks) : null;
}

const CRC32_TABLE = (() => {
	const tbl = new Uint32Array(256);
	for (let i = 0; i < 256; i++) {
		let c = i;
		for (let k = 0; k < 8; k++) {
			c = (c & 1) ? (0xedb88320 ^ (c >>> 1)) : (c >>> 1);
		}
		tbl[i] = c >>> 0;
	}
	return tbl;
})();

function crc32(bytes) {
	let c = 0xffffffff;
	for (let i = 0; i < bytes.length; i++) {
		c = CRC32_TABLE[(c ^ bytes[i]) & 0xff] ^ (c >>> 8);
	}
	return (c ^ 0xffffffff) >>> 0;
}

function packAlignedUsdz(entries) {
	const enc = new TextEncoder();
	const localChunks = [];
	const centralChunks = [];
	let offset = 0;

	for (const entry of entries) {
		const nameBytes = enc.encode(entry.name);
		const data = entry.data;
		const crc = crc32(data);

		// Compute extra-field padding so file data payload begins on exact 64-byte boundary
		const headerFixed = 30 + nameBytes.length;
		const rem = (offset + headerFixed) % 64;
		let extraLen = rem === 0 ? 0 : (64 - rem);
		if (extraLen > 0 && extraLen < 4) extraLen += 64;
		const extra = new Uint8Array(extraLen);
		if (extraLen >= 4) {
			extra[0] = 0x55; // 'U'
			extra[1] = 0x53; // 'S'
			const payloadLen = extraLen - 4;
			extra[2] = payloadLen & 0xff;
			extra[3] = (payloadLen >> 8) & 0xff;
		}

		const lh = new Uint8Array(30 + nameBytes.length + extraLen);
		const dv = new DataView(lh.buffer);
		dv.setUint32(0, 0x04034b50, true);
		dv.setUint16(4, 20, true);
		dv.setUint16(6, 0, true);
		dv.setUint16(8, 0, true); // STORED (uncompressed required by Apple USDZ)
		dv.setUint16(10, 0, true);
		dv.setUint16(12, 0, true);
		dv.setUint32(14, crc, true);
		dv.setUint32(18, data.length, true);
		dv.setUint32(22, data.length, true);
		dv.setUint16(26, nameBytes.length, true);
		dv.setUint16(28, extraLen, true);
		lh.set(nameBytes, 30);
		if (extraLen) lh.set(extra, 30 + nameBytes.length);

		localChunks.push(lh, data);

		const ch = new Uint8Array(46 + nameBytes.length);
		const cdv = new DataView(ch.buffer);
		cdv.setUint32(0, 0x02014b50, true);
		cdv.setUint16(4, 20, true);
		cdv.setUint16(6, 20, true);
		cdv.setUint16(8, 0, true);
		cdv.setUint16(10, 0, true);
		cdv.setUint16(12, 0, true);
		cdv.setUint16(14, 0, true);
		cdv.setUint32(16, crc, true);
		cdv.setUint32(20, data.length, true);
		cdv.setUint32(24, data.length, true);
		cdv.setUint16(28, nameBytes.length, true);
		cdv.setUint16(30, 0, true);
		cdv.setUint16(32, 0, true);
		cdv.setUint16(34, 0, true);
		cdv.setUint16(36, 0, true);
		cdv.setUint32(38, 0, true);
		cdv.setUint32(42, offset, true);
		ch.set(nameBytes, 46);
		centralChunks.push(ch);

		offset += lh.length + data.length;
	}

	const cdOffset = offset;
	let cdSize = 0;
	for (const c of centralChunks) cdSize += c.length;

	const eocd = new Uint8Array(22);
	const edv = new DataView(eocd.buffer);
	edv.setUint32(0, 0x06054b50, true);
	edv.setUint16(4, 0, true);
	edv.setUint16(6, 0, true);
	edv.setUint16(8, entries.length, true);
	edv.setUint16(10, entries.length, true);
	edv.setUint32(12, cdSize, true);
	edv.setUint32(16, cdOffset, true);
	edv.setUint16(20, 0, true);

	const totalLen = offset + cdSize + 22;
	const out = new Uint8Array(totalLen);
	let p = 0;
	for (const chunk of localChunks) { out.set(chunk, p); p += chunk.length; }
	for (const chunk of centralChunks) { out.set(chunk, p); p += chunk.length; }
	out.set(eocd, p);
	return out;
}

async function canvasToPngBytes(canvas) {
	return new Promise((resolve) => {
		canvas.toBlob(async (blob) => {
			if (!blob) return resolve(new Uint8Array(0));
			const buf = await blob.arrayBuffer();
			resolve(new Uint8Array(buf));
		}, 'image/png');
	});
}

async function exportSceneToUsdzBlob(THREE, root) {
	root.updateMatrixWorld(true);
	const groupsByMat = new Map();
	const v = new THREE.Vector3();

	root.traverse((obj) => {
		if (!obj.isMesh || !obj.geometry || !obj.material) return;
		const mat = Array.isArray(obj.material) ? obj.material[0] : obj.material;
		const key = mat.uuid;
		if (!groupsByMat.has(key)) {
			groupsByMat.set(key, { mat, points: [], uvs: [], indices: [] });
		}
		const bucket = groupsByMat.get(key);
		const geo = obj.geometry;
		const posAttr = geo.attributes.position;
		const uvAttr = geo.attributes.uv;
		if (!posAttr) return;

		const baseIdx = bucket.points.length / 3;
		for (let i = 0; i < posAttr.count; i++) {
			v.fromBufferAttribute(posAttr, i).applyMatrix4(obj.matrixWorld);
			bucket.points.push(v.x, v.y, v.z);
			if (uvAttr) {
				bucket.uvs.push(uvAttr.getX(i), uvAttr.getY(i));
			} else {
				bucket.uvs.push(0, 0);
			}
		}

		if (geo.index) {
			const idxArr = geo.index.array;
			for (let i = 0; i < idxArr.length; i++) {
				bucket.indices.push(baseIdx + idxArr[i]);
			}
		} else {
			for (let i = 0; i < posAttr.count; i++) {
				bucket.indices.push(baseIdx + i);
			}
		}
	});

	const lines = [
		'#usda 1.0',
		'(',
		'    defaultPrim = "DeSpaceProduct"',
		'    metersPerUnit = 1',
		'    upAxis = "Y"',
		')',
		'',
		'def Xform "DeSpaceProduct" (',
		'    kind = "component"',
		')',
		'{',
		'    def Scope "Materials"',
		'    {',
	];

	const texEntries = [];
	let matIdx = 0;
	const buckets = Array.from(groupsByMat.values());

	for (const b of buckets) {
		matIdx++;
		b.safeName = `Mat_${matIdx}`;
		const m = b.mat;
		const rough = Number(m.roughness ?? 0.5).toFixed(3);
		const metal = Number(m.metalness ?? 0.03).toFixed(3);
		const opacity = m.transparent ? Number(m.opacity ?? 0.25).toFixed(3) : '1.0';
		const col = m.color || new THREE.Color('#c89b6e');
		const rgbStr = `(${col.r.toFixed(4)}, ${col.g.toFixed(4)}, ${col.b.toFixed(4)})`;

		let texPath = '';
		if (m.userData && m.userData.albedoCanvas) {
			const pngBytes = await canvasToPngBytes(m.userData.albedoCanvas);
			if (pngBytes.length > 0) {
				texPath = `textures/mat_${matIdx}.png`;
				texEntries.push({ name: texPath, data: pngBytes });
			}
		}

		lines.push(`        def Material "${b.safeName}"`);
		lines.push('        {');
		lines.push(`            token outputs:surface.connect = </DeSpaceProduct/Materials/${b.safeName}/PBRShader.outputs:surface>`);
		lines.push('            def Shader "PBRShader"');
		lines.push('            {');
		lines.push('                uniform token info:id = "UsdPreviewSurface"');
		if (texPath) {
			lines.push(`                color3f inputs:diffuseColor.connect = </DeSpaceProduct/Materials/${b.safeName}/DiffuseTex.outputs:rgb>`);
		} else {
			lines.push(`                color3f inputs:diffuseColor = ${rgbStr}`);
		}
		lines.push(`                float inputs:roughness = ${rough}`);
		lines.push(`                float inputs:metallic = ${metal}`);
		lines.push(`                float inputs:opacity = ${opacity}`);
		lines.push('                token outputs:surface');
		lines.push('            }');
		if (texPath) {
			lines.push('            def Shader "stReader"');
			lines.push('            {');
			lines.push('                uniform token info:id = "UsdPrimvarReader_float2"');
			lines.push('                string inputs:varname = "st"');
			lines.push('                float2 outputs:result');
			lines.push('            }');
			lines.push('            def Shader "DiffuseTex"');
			lines.push('            {');
			lines.push('                uniform token info:id = "UsdUVTexture"');
			lines.push(`                asset inputs:file = @${texPath}@`);
			lines.push('                token inputs:wrapS = "repeat"');
			lines.push('                token inputs:wrapT = "repeat"');
			lines.push(`                float2 inputs:st.connect = </DeSpaceProduct/Materials/${b.safeName}/stReader.outputs:result>`);
			lines.push('                float3 outputs:rgb');
			lines.push('            }');
		}
		lines.push('        }');
	}
	lines.push('    }');

	let meshIdx = 0;
	for (const b of buckets) {
		if (!b.indices.length) continue;
		meshIdx++;
		const triCount = Math.floor(b.indices.length / 3);
		const counts = new Array(triCount).fill('3').join(', ');
		const idxStr = b.indices.slice(0, triCount * 3).join(', ');
		const pts = [];
		for (let i = 0; i < b.points.length; i += 3) {
			pts.push(`(${b.points[i].toFixed(4)}, ${b.points[i + 1].toFixed(4)}, ${b.points[i + 2].toFixed(4)})`);
		}
		const uvs = [];
		for (let i = 0; i < b.uvs.length; i += 2) {
			uvs.push(`(${b.uvs[i].toFixed(4)}, ${b.uvs[i + 1].toFixed(4)})`);
		}

		lines.push(`    def Mesh "Part_${meshIdx}"`);
		lines.push('    {');
		lines.push(`        rel material:binding = </DeSpaceProduct/Materials/${b.safeName}>`);
		lines.push(`        int[] faceVertexCounts = [${counts}]`);
		lines.push(`        int[] faceVertexIndices = [${idxStr}]`);
		lines.push(`        point3f[] points = [${pts.join(', ')}]`);
		lines.push(`        texCoord2f[] primvars:st = [${uvs.join(', ')}] (`);
		lines.push('            interpolation = "vertex"');
		lines.push('        )');
		lines.push('    }');
	}
	lines.push('}');

	const usdaBytes = new TextEncoder().encode(lines.join('\n') + '\n');
	const allEntries = [{ name: 'model.usda', data: usdaBytes }, ...texEntries];
	const zipBytes = packAlignedUsdz(allEntries);
	return new Blob([zipBytes], { type: 'model/vnd.usdz+zip' });
}

/* ============================================================================
 * 8. OFFLINE HTML5 CANVAS PHOTO PALETTE EXTRACTOR
 * ========================================================================== */

function findNearestPresetForRgb(r, g, b) {
	let bestKey = 'oak_natural';
	let bestDist = Infinity;
	for (const [key, spec] of Object.entries(MATERIAL_PRESETS)) {
		if (spec.kind === 'metal' || spec.kind === 'quilted' || spec.kind === 'weave') continue;
		const [pr, pg, pb] = hexToRgb(spec.base);
		const d = Math.hypot((r - pr) * 1.1, (g - pg) * 1.2, (b - pb) * 0.9);
		if (d < bestDist) {
			bestDist = d;
			bestKey = key;
		}
	}
	return bestKey;
}

function extractPaletteFromDataUrl(dataUrl) {
	return new Promise((resolve) => {
		const img = new Image();
		img.onload = () => {
			const c = document.createElement('canvas');
			const w = 140;
			const h = Math.max(40, Math.round((img.height / Math.max(1, img.width)) * w));
			c.width = w;
			c.height = h;
			const ctx = c.getContext('2d');
			ctx.drawImage(img, 0, 0, w, h);
			const pixels = ctx.getImageData(0, 0, w, h).data;

			const buckets = new Map();
			for (let y = Math.floor(h * 0.12); y < Math.floor(h * 0.88); y++) {
				for (let x = Math.floor(w * 0.12); x < Math.floor(w * 0.88); x++) {
					const i = (y * w + x) * 4;
					const r = pixels[i];
					const g = pixels[i + 1];
					const b = pixels[i + 2];
					const a = pixels[i + 3];
					if (a < 200) continue;
					const maxC = Math.max(r, g, b);
					const minC = Math.min(r, g, b);
					const lum = 0.299 * r + 0.587 * g + 0.114 * b;
					const sat = maxC > 0 ? (maxC - minC) / maxC : 0;
					// Filter out pure white studio backdrop and deep black floor shadow
					if (lum > 236 && sat < 0.12) continue;
					if (lum < 22) continue;
					const qk = `${r >> 4},${g >> 4},${b >> 4}`;
					let entry = buckets.get(qk);
					if (!entry) {
						entry = { count: 0, sr: 0, sg: 0, sb: 0 };
						buckets.set(qk, entry);
					}
					entry.count++;
					entry.sr += r;
					entry.sg += g;
					entry.sb += b;
				}
			}

			const sorted = Array.from(buckets.values()).sort((a, b) => b.count - a.count);
			if (!sorted.length) {
				return resolve({ primaryHex: '#c89b6e', secondaryHex: '#a7794e', primaryPreset: 'oak_natural', secondaryPreset: 'oak_natural' });
			}

			const p0 = sorted[0];
			const pr = p0.sr / p0.count;
			const pg = p0.sg / p0.count;
			const pb = p0.sb / p0.count;
			const primaryHex = rgbToHex(pr, pg, pb);
			const primaryPreset = findNearestPresetForRgb(pr, pg, pb);

			let sec = p0;
			for (let i = 1; i < sorted.length; i++) {
				const cand = sorted[i];
				const cr = cand.sr / cand.count;
				const cg = cand.sg / cand.count;
				const cb = cand.sb / cand.count;
				if (Math.hypot(cr - pr, cg - pg, cb - pb) > 42 && cand.count > p0.count * 0.08) {
					sec = cand;
					break;
				}
			}
			const sr = sec.sr / sec.count;
			const sg = sec.sg / sec.count;
			const sb = sec.sb / sec.count;
			const secondaryHex = rgbToHex(sr, sg, sb);
			const secondaryPreset = findNearestPresetForRgb(sr, sg, sb);

			resolve({ primaryHex, secondaryHex, primaryPreset, secondaryPreset });
		};
		img.onerror = () => resolve({ primaryHex: '#c89b6e', secondaryHex: '#c89b6e', primaryPreset: 'oak_natural', secondaryPreset: 'oak_natural' });
		img.src = dataUrl;
	});
}

/* ============================================================================
 * 9. MAIN STUDIO CONTROLLER (INTERACTIVE THREE.JS + FORM + AJAX PUBLISH)
 * ========================================================================== */

async function bootStudio() {
	const stageEl = document.getElementById('ds3dbStage');
	if (!stageEl || !CFG.threeVendorUrl) return;

	const vendor = CFG.threeVendorUrl;
	const [THREE, { OrbitControls }, { RoomEnvironment }, { GLTFExporter }] = await Promise.all([
		import(`${vendor}three.module.min.js`),
		import(`${vendor}controls/OrbitControls.js`),
		import(`${vendor}environments/RoomEnvironment.js`),
		import(`${vendor}exporters/GLTFExporter.js`),
	]);

	// Populate material selects
	const matSelectIds = ['ds3dbMatPrimary', 'ds3dbMatSecondary', 'ds3dbMatTop', 'ds3dbMatAccent', 'ds3dbMatInterior'];
	for (const id of matSelectIds) {
		const sel = document.getElementById(id);
		if (!sel) continue;
		sel.innerHTML = Object.entries(MATERIAL_PRESETS)
			.map(([k, v]) => `<option value="${k}">${v.label}</option>`)
			.join('');
	}

	// Render 12 Quick Blueprint Preset Cards
	const presetsContainer = document.getElementById('ds3dbBlueprintPresets');
	if (presetsContainer) {
		presetsContainer.innerHTML = QUICK_BLUEPRINTS.map((item, idx) => `
			<button type="button" class="ds3db-preset-card ${idx === 0 ? 'is-active' : ''}" data-preset-id="${item.id}">
				<span class="ds3db-preset-swatches">
					<i style="background:${item.swatch[0]}"></i>
					<i style="background:${item.swatch[1]}"></i>
				</span>
				<span class="ds3db-preset-text">
					<strong>${item.title}</strong>
					<small>${item.sub}</small>
				</span>
			</button>
		`).join('');
	}

	// Studio State
	const state = {
		blueprint: {
			...QUICK_BLUEPRINTS[0].bp,
			primary_hex: '#c89b6e',
			secondary_hex: '#c89b6e',
			top_hex: '#c89b6e',
			accent_hex: '#202022',
			interior_hex: '#d9c3a5',
			use_custom_hex: false,
		},
		photos: { front: null, perspective: null, side: null, back: null, top: null }, // { file, dataUrl }
		allOpen: false,
		autoRotate: false,
		compareActive: false,
		partStates: new Map(), // part -> { current: 0, target: 0 }
		interactiveParts: [],
		currentRoot: null,
		textureCache: new Map(),
		vertexCount: 0,
		faceCount: 0,
	};

	// Three.js Showroom Scene Setup (matching upgraded frontend ax-room-visualizer.js)
	const scene = new THREE.Scene();
	scene.background = new THREE.Color('#f4efe7');

	const width = stageEl.clientWidth || 560;
	const height = stageEl.clientHeight || 480;
	const camera = new THREE.PerspectiveCamera(34, width / height, 0.05, 50);
	camera.position.set(1.65, 1.35, 2.25);

	const renderer = new THREE.WebGLRenderer({
		antialias: true,
		alpha: false,
		preserveDrawingBuffer: true, // Needed for clean 3D studio thumbnail capture
	});
	renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
	renderer.setSize(width, height);
	renderer.outputColorSpace = THREE.SRGBColorSpace;
	renderer.toneMapping = THREE.ACESFilmicToneMapping;
	renderer.toneMappingExposure = 1.06;
	renderer.shadowMap.enabled = true;
	renderer.shadowMap.type = THREE.PCFSoftShadowMap;
	stageEl.innerHTML = '';
	stageEl.appendChild(renderer.domElement);

	const pmrem = new THREE.PMREMGenerator(renderer);
	scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
	scene.environmentIntensity = 0.68;

	// 3-Point Studio Lighting + 2048px Fitted Shadows
	const hemi = new THREE.HemisphereLight(0xfffaf3, 0xd8cec0, 0.72);
	scene.add(hemi);

	const keyLight = new THREE.DirectionalLight(0xfff8ef, 1.55);
	keyLight.position.set(2.4, 3.8, 2.8);
	keyLight.castShadow = true;
	keyLight.shadow.mapSize.set(2048, 2048);
	keyLight.shadow.bias = -0.0004;
	keyLight.shadow.normalBias = 0.015;
	keyLight.shadow.camera.near = 0.5;
	keyLight.shadow.camera.far = 12;
	keyLight.shadow.camera.left = -2.0;
	keyLight.shadow.camera.right = 2.0;
	keyLight.shadow.camera.top = 2.4;
	keyLight.shadow.camera.bottom = -1.2;
	scene.add(keyLight);

	const fillLight = new THREE.DirectionalLight(0xeef4ff, 0.45);
	fillLight.position.set(-2.6, 1.8, 1.8);
	scene.add(fillLight);

	const rimLight = new THREE.DirectionalLight(0xfff4e0, 0.36);
	rimLight.position.set(0.4, 2.5, -2.8);
	scene.add(rimLight);

	// Studio Floor + Soft Shadow Catcher + Subtle Architectural Grid
	const shadowFloor = new THREE.Mesh(
		new THREE.PlaneGeometry(14, 14),
		new THREE.ShadowMaterial({ opacity: 0.22 })
	);
	shadowFloor.rotation.x = -Math.PI / 2;
	shadowFloor.position.y = 0.0005;
	shadowFloor.receiveShadow = true;
	scene.add(shadowFloor);

	const studioGrid = new THREE.GridHelper(4.4, 22, 0xd4c8b8, 0xe6ded2);
	studioGrid.position.y = 0;
	scene.add(studioGrid);

	const controls = new OrbitControls(camera, renderer.domElement);
	controls.enableDamping = true;
	controls.dampingFactor = 0.06;
	controls.maxPolarAngle = Math.PI * 0.495;
	controls.minDistance = 0.65;
	controls.maxDistance = 8.0;
	controls.target.set(0, 0.54, 0);
	controls.update();

	// Resize observer
	const ro = new ResizeObserver(() => {
		const w = stageEl.clientWidth || 520;
		const h = stageEl.clientHeight || 460;
		camera.aspect = w / h;
		camera.updateProjectionMatrix();
		renderer.setSize(w, h);
	});
	ro.observe(stageEl);

	// Raycaster for click-to-open interactive doors & drawers
	const raycaster = new THREE.Raycaster();
	const pointerDownPos = new THREE.Vector2();
	renderer.domElement.addEventListener('pointerdown', (e) => {
		pointerDownPos.set(e.clientX, e.clientY);
	});
	renderer.domElement.addEventListener('pointerup', (e) => {
		if (Math.hypot(e.clientX - pointerDownPos.x, e.clientY - pointerDownPos.y) > 6) return;
		const rect = renderer.domElement.getBoundingClientRect();
		const ndc = new THREE.Vector2(
			((e.clientX - rect.left) / rect.width) * 2 - 1,
			-((e.clientY - rect.top) / rect.height) * 2 + 1
		);
		raycaster.setFromCamera(ndc, camera);
		if (!state.currentRoot) return;
		const hits = raycaster.intersectObject(state.currentRoot, true);
		for (const hit of hits) {
			let node = hit.object;
			while (node && node !== state.currentRoot) {
				if (node.userData && node.userData.despaceInteractive) {
					const st = state.partStates.get(node);
					if (st) {
						st.target = st.target > 0.5 ? 0 : 1;
						syncPartChips();
					}
					return;
				}
				node = node.parent;
			}
		}
	});

	function fitCamera(view = 'three_quarter') {
		if (!state.currentRoot) return;
		const box = new THREE.Box3().setFromObject(state.currentRoot);
		const size = box.getSize(new THREE.Vector3());
		const center = box.getCenter(new THREE.Vector3());
		const maxDim = Math.max(size.x, size.y, size.z, 0.6);
		const dist = maxDim * 1.95;

		controls.target.copy(center);
		if (view === 'front') {
			camera.position.set(center.x, center.y + size.y * 0.05, center.z + dist);
		} else if (view === 'side') {
			camera.position.set(center.x + dist, center.y + size.y * 0.08, center.z + 0.05);
		} else if (view === 'top') {
			camera.position.set(center.x, center.y + dist * 1.15, center.z + 0.35);
		} else {
			camera.position.set(center.x + dist * 0.58, center.y + size.y * 0.28 + dist * 0.24, center.z + dist * 0.86);
		}
		controls.update();

		// Tighten shadow frustum around product bounds
		const r = Math.max(1.2, maxDim * 1.15);
		keyLight.shadow.camera.left = -r;
		keyLight.shadow.camera.right = r;
		keyLight.shadow.camera.top = r + 0.6;
		keyLight.shadow.camera.bottom = -r * 0.6;
		keyLight.shadow.camera.updateProjectionMatrix();
	}

	function syncPartChips() {
		const listEl = document.getElementById('ds3dbPartsList');
		if (!listEl) return;
		if (!state.interactiveParts.length) {
			listEl.innerHTML = '<span class="ds3db-parts-empty">Mẫu thiết kế mở (không có cánh/ngăn kéo động)</span>';
			return;
		}
		listEl.innerHTML = '';
		state.interactiveParts.forEach((part) => {
			const st = state.partStates.get(part) || { target: 0 };
			const btn = document.createElement('button');
			btn.type = 'button';
			btn.className = `ds3db-part-chip ${st.target > 0.5 ? 'is-open' : ''}`;
			btn.textContent = `${st.target > 0.5 ? '📂' : '📁'} ${part.userData.label || part.name}`;
			btn.addEventListener('click', () => {
				st.target = st.target > 0.5 ? 0 : 1;
				syncPartChips();
			});
			listEl.appendChild(btn);
		});
	}

	function rebuildModel(refitCamera = false) {
		if (state.currentRoot) {
			scene.remove(state.currentRoot);
			state.currentRoot.traverse((obj) => {
				if (obj.isMesh && obj.geometry) obj.geometry.dispose();
			});
		}

		const { root, interactiveParts } = buildProductScene(THREE, state.blueprint, state.textureCache);
		state.currentRoot = root;
		state.interactiveParts = interactiveParts;
		state.partStates.clear();
		state.allOpen = false;
		const btnOpen = document.getElementById('ds3dbBtnToggleOpen');
		if (btnOpen) btnOpen.innerHTML = '<span>🚪</span> Mở hết cửa';

		interactiveParts.forEach((p) => state.partStates.set(p, { current: 0, target: 0 }));
		scene.add(root);

		// Compute real geometry telemetry
		let verts = 0;
		let tris = 0;
		const matSet = new Set();
		root.traverse((obj) => {
			if (!obj.isMesh || !obj.geometry) return;
			const g = obj.geometry;
			if (g.attributes.position) verts += g.attributes.position.count;
			if (g.index) tris += g.index.count / 3;
			else if (g.attributes.position) tris += g.attributes.position.count / 3;
			if (obj.material) matSet.add(obj.material.uuid);
		});
		state.vertexCount = Math.round(verts);
		state.faceCount = Math.round(tris);

		document.getElementById('ds3dbStatVerts').textContent = state.vertexCount.toLocaleString('vi-VN');
		document.getElementById('ds3dbStatTris').textContent = state.faceCount.toLocaleString('vi-VN');
		document.getElementById('ds3dbStatParts').textContent = String(interactiveParts.length);
		document.getElementById('ds3dbStatMats').textContent = String(matSet.size);
		document.getElementById('ds3dbDimBadge').textContent =
			`${state.blueprint.width} × ${state.blueprint.depth} × ${state.blueprint.height} cm`;

		const nameVal = (document.getElementById('ds3dbName')?.value || '').trim();
		document.getElementById('ds3dbPreviewTitle').textContent = nameVal || 'Mô hình 3D DeSpace';

		syncPartChips();
		if (refitCamera) fitCamera('three_quarter');
	}

	// Render & smooth articulation animation loop
	function animate() {
		requestAnimationFrame(animate);
		if (state.autoRotate) {
			controls.autoRotate = true;
			controls.autoRotateSpeed = 1.6;
		} else {
			controls.autoRotate = false;
		}
		controls.update();

		for (const [part, st] of state.partStates.entries()) {
			if (Math.abs(st.current - st.target) > 0.001) {
				st.current += (st.target - st.current) * 0.14;
				const u = part.userData;
				const base = u.baseTranslation || [0, 0, 0];
				if (u.type === 'hinge_door') {
					part.rotation.y = Number(u.openValue || 1.45) * st.current;
				} else if (u.type === 'drawer' || u.type === 'slide_door') {
					part.position.set(
						base[0] + (u.axis === 'x' ? Number(u.openValue || 0.35) * st.current : 0),
						base[1] + (u.axis === 'y' ? Number(u.openValue || 0.2) * st.current : 0),
						base[2] + (u.axis === 'z' ? Number(u.openValue || 0.22) * st.current : 0)
					);
				}
			}
		}

		renderer.render(scene, camera);
	}
	animate();

	/* ------------------------------------------------------------------------
	 * Form <-> Blueprint Synchronization
	 * ---------------------------------------------------------------------- */
	const el = (id) => document.getElementById(id);

	function writeBlueprintToForm(bp) {
		el('ds3dbDimW').value = bp.width;
		el('ds3dbDimD').value = bp.depth;
		el('ds3dbDimH').value = bp.height;
		el('ds3dbArchetype').value = bp.archetype;
		el('ds3dbDoors').value = String(bp.doors);
		el('ds3dbDrawers').value = String(bp.drawers);
		el('ds3dbShelves').value = String(bp.shelves);
		el('ds3dbDoorStyle').value = bp.door_style;
		el('ds3dbHandleStyle').value = bp.handle_style;
		el('ds3dbHandlePos').value = bp.handle_pos;
		el('ds3dbHandleMat').value = bp.handle_mat;
		el('ds3dbLegStyle').value = bp.leg_style;
		el('ds3dbLegH').value = String(bp.leg_h);
		el('ds3dbLegHVal').textContent = String(bp.leg_h);

		el('ds3dbOpenCenter').checked = Boolean(bp.open_center_niche);
		el('ds3dbOpenTop').checked = Boolean(bp.open_top_niche);
		el('ds3dbExtDrawer').checked = Boolean(bp.external_drawer);
		el('ds3dbSlidingDoor').checked = Boolean(bp.has_sliding_door);
		el('ds3dbHasLock').checked = Boolean(bp.has_lock);
		el('ds3dbThickTop').checked = Boolean(bp.thick_top);
		el('ds3dbGlassCubbies').checked = Boolean(bp.glass_cubbies);
		el('ds3dbAsymmetric').checked = Boolean(bp.asymmetric_shelves);

		el('ds3dbMatPrimary').value = bp.primary_preset;
		el('ds3dbMatSecondary').value = bp.secondary_preset;
		el('ds3dbMatTop').value = bp.top_preset || bp.primary_preset;
		el('ds3dbMatAccent').value = bp.accent_preset;
		el('ds3dbMatInterior').value = bp.interior_preset;

		el('ds3dbColorPrimary').value = bp.primary_hex || MATERIAL_PRESETS[bp.primary_preset]?.base || '#c89b6e';
		el('ds3dbColorSecondary').value = bp.secondary_hex || MATERIAL_PRESETS[bp.secondary_preset]?.base || '#c89b6e';
		el('ds3dbColorTop').value = bp.top_hex || MATERIAL_PRESETS[bp.top_preset || bp.primary_preset]?.base || '#c89b6e';
		el('ds3dbColorAccent').value = bp.accent_hex || MATERIAL_PRESETS[bp.accent_preset]?.base || '#202022';
		el('ds3dbColorInterior').value = bp.interior_hex || MATERIAL_PRESETS[bp.interior_preset]?.base || '#d9c3a5';
		el('ds3dbUseCustomHex').checked = Boolean(bp.use_custom_hex);
	}

	function readFormIntoBlueprint() {
		const bp = state.blueprint;
		bp.width = Math.max(25, Math.min(360, Number(el('ds3dbDimW').value) || 100));
		bp.depth = Math.max(20, Math.min(240, Number(el('ds3dbDimD').value) || 36));
		bp.height = Math.max(30, Math.min(260, Number(el('ds3dbDimH').value) || 108));
		bp.archetype = el('ds3dbArchetype').value;
		bp.doors = Number(el('ds3dbDoors').value) || 0;
		bp.drawers = Number(el('ds3dbDrawers').value) || 0;
		bp.shelves = Number(el('ds3dbShelves').value) || 4;
		bp.door_style = el('ds3dbDoorStyle').value;
		bp.handle_style = el('ds3dbHandleStyle').value;
		bp.handle_pos = el('ds3dbHandlePos').value;
		bp.handle_mat = el('ds3dbHandleMat').value;
		bp.leg_style = el('ds3dbLegStyle').value;
		bp.leg_h = Number(el('ds3dbLegH').value) || 0;
		el('ds3dbLegHVal').textContent = String(bp.leg_h);

		bp.open_center_niche = el('ds3dbOpenCenter').checked;
		bp.open_top_niche = el('ds3dbOpenTop').checked;
		bp.external_drawer = el('ds3dbExtDrawer').checked;
		bp.has_sliding_door = el('ds3dbSlidingDoor').checked;
		bp.has_lock = el('ds3dbHasLock').checked;
		bp.thick_top = el('ds3dbThickTop').checked;
		bp.glass_cubbies = el('ds3dbGlassCubbies').checked;
		bp.asymmetric_shelves = el('ds3dbAsymmetric').checked;

		bp.primary_preset = el('ds3dbMatPrimary').value;
		bp.secondary_preset = el('ds3dbMatSecondary').value;
		bp.top_preset = el('ds3dbMatTop').value;
		bp.accent_preset = el('ds3dbMatAccent').value;
		bp.interior_preset = el('ds3dbMatInterior').value;

		bp.primary_hex = el('ds3dbColorPrimary').value;
		bp.secondary_hex = el('ds3dbColorSecondary').value;
		bp.top_hex = el('ds3dbColorTop').value;
		bp.accent_hex = el('ds3dbColorAccent').value;
		bp.interior_hex = el('ds3dbColorInterior').value;
		bp.use_custom_hex = el('ds3dbUseCustomHex').checked;
	}

	function setActiveStep(stepNum) {
		document.querySelectorAll('.ds3db-stepper__item').forEach((item) => {
			const n = Number(item.dataset.step);
			item.classList.toggle('is-active', n === stepNum);
			item.classList.toggle('is-done', n < stepNum);
		});
	}

	// Wire Quick Blueprint Preset Cards
	presetsContainer?.addEventListener('click', (e) => {
		const btn = e.target.closest('.ds3db-preset-card');
		if (!btn) return;
		const preset = QUICK_BLUEPRINTS.find((p) => p.id === btn.dataset.presetId);
		if (!preset) return;
		document.querySelectorAll('.ds3db-preset-card').forEach((c) => c.classList.remove('is-active'));
		btn.classList.add('is-active');

		state.blueprint = {
			...preset.bp,
			primary_hex: MATERIAL_PRESETS[preset.bp.primary_preset]?.base || '#c89b6e',
			secondary_hex: MATERIAL_PRESETS[preset.bp.secondary_preset]?.base || '#c89b6e',
			top_hex: MATERIAL_PRESETS[preset.bp.top_preset || preset.bp.primary_preset]?.base || '#c89b6e',
			accent_hex: MATERIAL_PRESETS[preset.bp.accent_preset]?.base || '#202022',
			interior_hex: MATERIAL_PRESETS[preset.bp.interior_preset]?.base || '#d9c3a5',
			use_custom_hex: false,
		};
		writeBlueprintToForm(state.blueprint);
		rebuildModel(true);
		setActiveStep(3);
	});

	// Wire all architectural & material inputs to live-rebuild 3D preview
	const liveRebuildIds = [
		'ds3dbDimW', 'ds3dbDimD', 'ds3dbDimH', 'ds3dbArchetype', 'ds3dbDoors', 'ds3dbDrawers',
		'ds3dbShelves', 'ds3dbDoorStyle', 'ds3dbHandleStyle', 'ds3dbHandlePos', 'ds3dbHandleMat',
		'ds3dbLegStyle', 'ds3dbLegH', 'ds3dbOpenCenter', 'ds3dbOpenTop', 'ds3dbExtDrawer',
		'ds3dbSlidingDoor', 'ds3dbHasLock', 'ds3dbThickTop', 'ds3dbGlassCubbies', 'ds3dbAsymmetric',
		'ds3dbMatPrimary', 'ds3dbMatSecondary', 'ds3dbMatTop', 'ds3dbMatAccent', 'ds3dbMatInterior',
		'ds3dbUseCustomHex',
	];
	let rebuildTimer = null;
	const scheduleRebuild = (refit = false) => {
		clearTimeout(rebuildTimer);
		rebuildTimer = setTimeout(() => {
			readFormIntoBlueprint();
			rebuildModel(refit);
			setActiveStep(3);
		}, 40);
	};

	liveRebuildIds.forEach((id) => {
		const node = el(id);
		if (!node) return;
		const isDim = id.startsWith('ds3dbDim') || id === 'ds3dbArchetype';
		node.addEventListener('change', () => {
			// Sync color swatch preview when preset dropdown changes
			if (id.startsWith('ds3dbMat')) {
				const zone = id.replace('ds3dbMat', '');
				const colEl = el('ds3dbColor' + zone);
				const spec = MATERIAL_PRESETS[node.value];
				if (colEl && spec) colEl.value = spec.base;
			}
			scheduleRebuild(isDim);
		});
		if (node.type === 'range' || node.type === 'number') {
			node.addEventListener('input', () => scheduleRebuild(false));
		}
	});

	['ds3dbColorPrimary', 'ds3dbColorSecondary', 'ds3dbColorTop', 'ds3dbColorAccent', 'ds3dbColorInterior'].forEach((id) => {
		el(id)?.addEventListener('input', () => {
			el('ds3dbUseCustomHex').checked = true;
			scheduleRebuild(false);
		});
	});

	el('ds3dbName')?.addEventListener('input', () => {
		const v = el('ds3dbName').value.trim();
		el('ds3dbPreviewTitle').textContent = v || 'Mô hình 3D DeSpace';
	});

	el('ds3dbBtnGenSku')?.addEventListener('click', () => {
		const suffix = Math.floor(100 + Math.random() * 899);
		el('ds3dbSku').value = `AXG-STR-${suffix}`;
	});

	/* ------------------------------------------------------------------------
	 * Stage Controls (Cameras, Open All, Auto Rotate, Photo Overlay, Downloads)
	 * ---------------------------------------------------------------------- */
	document.querySelectorAll('.ds3db-cam-btn').forEach((btn) => {
		btn.addEventListener('click', () => {
			document.querySelectorAll('.ds3db-cam-btn').forEach((b) => b.classList.remove('is-active'));
			btn.classList.add('is-active');
			fitCamera(btn.dataset.cam);
		});
	});

	el('ds3dbBtnToggleOpen')?.addEventListener('click', () => {
		state.allOpen = !state.allOpen;
		for (const st of state.partStates.values()) {
			st.target = state.allOpen ? 1 : 0;
		}
		el('ds3dbBtnToggleOpen').innerHTML = state.allOpen ? '<span>🚪</span> Đóng hết cửa' : '<span>🚪</span> Mở hết cửa';
		syncPartChips();
	});

	el('ds3dbBtnAutoRotate')?.addEventListener('click', () => {
		state.autoRotate = !state.autoRotate;
		el('ds3dbBtnAutoRotate').classList.toggle('is-active', state.autoRotate);
	});

	function updateCompareOverlay() {
		const overlay = el('ds3dbRefOverlay');
		const bar = el('ds3dbCompareBar');
		const img = el('ds3dbRefImg');
		const btn = el('ds3dbBtnCompare');
		const frontPhoto = state.photos.front;

		btn.disabled = !frontPhoto;
		if (!frontPhoto) {
			state.compareActive = false;
			overlay.hidden = true;
			bar.hidden = true;
			btn.classList.remove('is-active');
			return;
		}
		img.src = frontPhoto.dataUrl;
		overlay.hidden = !state.compareActive;
		bar.hidden = !state.compareActive;
		btn.classList.toggle('is-active', state.compareActive);

		const mode = el('ds3dbCompareMode').value;
		const opacity = Number(el('ds3dbCompareOpacity').value) / 100;
		overlay.classList.toggle('is-overlay-mode', mode === 'overlay');
		overlay.style.opacity = mode === 'overlay' ? String(opacity) : '1';
	}

	el('ds3dbBtnCompare')?.addEventListener('click', () => {
		if (!state.photos.front) return;
		state.compareActive = !state.compareActive;
		updateCompareOverlay();
	});
	el('ds3dbCompareMode')?.addEventListener('change', updateCompareOverlay);
	el('ds3dbCompareOpacity')?.addEventListener('input', updateCompareOverlay);

	/* ------------------------------------------------------------------------
	 * Multi-Angle Photo Uploader + AI Vision & Offline Palette Extraction
	 * ---------------------------------------------------------------------- */
	const ANGLE_ORDER = ['front', 'perspective', 'side', 'back', 'top'];

	function renderPhotoSlots() {
		ANGLE_ORDER.forEach((angle) => {
			const slot = document.querySelector(`.ds3db-slot[data-angle="${angle}"]`);
			if (!slot) return;
			const emptyEl = slot.querySelector('.ds3db-slot__empty');
			const imgEl = slot.querySelector('.ds3db-slot__img');
			const remBtn = slot.querySelector('.ds3db-slot__remove');
			const data = state.photos[angle];
			if (data) {
				emptyEl.hidden = true;
				imgEl.src = data.dataUrl;
				imgEl.hidden = false;
				remBtn.hidden = false;
				slot.classList.add('has-photo');
			} else {
				emptyEl.hidden = false;
				imgEl.src = '';
				imgEl.hidden = true;
				remBtn.hidden = true;
				slot.classList.remove('has-photo');
			}
		});
		updateCompareOverlay();
	}

	function loadPhotoIntoSlot(angle, file) {
		if (!file || !/^image\/(jpeg|png|webp)$/i.test(file.type)) return;
		if (file.size > 5 * 1024 * 1024) {
			el('ds3dbAiStatus').textContent = '⚠️ Ảnh vượt quá 5MB, vui lòng chọn ảnh nhẹ hơn.';
			return;
		}
		const reader = new FileReader();
		reader.onload = () => {
			state.photos[angle] = { file, dataUrl: String(reader.result || '') };
			renderPhotoSlots();
			setActiveStep(2);
		};
		reader.readAsDataURL(file);
	}

	function assignMultipleFiles(fileList) {
		const files = Array.from(fileList || []).filter((f) => /^image\/(jpeg|png|webp)$/i.test(f.type));
		let idx = 0;
		for (const angle of ANGLE_ORDER) {
			if (idx >= files.length) break;
			if (!state.photos[angle]) {
				loadPhotoIntoSlot(angle, files[idx++]);
			}
		}
		// If all slots full, overwrite from front
		for (let i = 0; idx < files.length && i < ANGLE_ORDER.length; i++) {
			loadPhotoIntoSlot(ANGLE_ORDER[i], files[idx++]);
		}
	}

	el('ds3dbBtnPickPhotos')?.addEventListener('click', () => el('ds3dbMultiPhotoInput')?.click());
	el('ds3dbMultiPhotoInput')?.addEventListener('change', (e) => {
		assignMultipleFiles(e.target.files);
		e.target.value = '';
	});

	const dropZone = el('ds3dbDropZone');
	dropZone?.addEventListener('dragover', (e) => {
		e.preventDefault();
		dropZone.classList.add('is-dragover');
	});
	dropZone?.addEventListener('dragleave', () => dropZone.classList.remove('is-dragover'));
	dropZone?.addEventListener('drop', (e) => {
		e.preventDefault();
		dropZone.classList.remove('is-dragover');
		assignMultipleFiles(e.dataTransfer?.files);
	});

	document.querySelectorAll('.ds3db-slot').forEach((slot) => {
		const angle = slot.dataset.angle;
		const input = slot.querySelector('.ds3db-slot-input');
		const remBtn = slot.querySelector('.ds3db-slot__remove');
		slot.addEventListener('click', (e) => {
			if (e.target === remBtn) return;
			input?.click();
		});
		input?.addEventListener('change', (e) => {
			if (e.target.files && e.target.files[0]) {
				loadPhotoIntoSlot(angle, e.target.files[0]);
				e.target.value = '';
			}
		});
		remBtn?.addEventListener('click', (e) => {
			e.stopPropagation();
			state.photos[angle] = null;
			renderPhotoSlots();
		});
	});

	async function runOfflinePaletteExtraction(prefixMsg = '') {
		const photo = state.photos.front || state.photos.perspective || state.photos.side;
		if (!photo) {
			el('ds3dbAiStatus').textContent = 'Vui lòng tải lên ít nhất 1 ảnh sản phẩm trước.';
			return;
		}
		const pal = await extractPaletteFromDataUrl(photo.dataUrl);
		state.blueprint.primary_preset = pal.primaryPreset;
		state.blueprint.secondary_preset = pal.secondaryPreset;
		state.blueprint.top_preset = pal.primaryPreset;
		state.blueprint.primary_hex = pal.primaryHex;
		state.blueprint.secondary_hex = pal.secondaryHex;
		state.blueprint.top_hex = pal.primaryHex;
		state.blueprint.use_custom_hex = true;
		writeBlueprintToForm(state.blueprint);
		rebuildModel(false);
		setActiveStep(3);
		el('ds3dbAiStatus').textContent = `${prefixMsg}Đã hút màu từ ảnh (${pal.primaryHex} / ${pal.secondaryHex}) và áp dụng lên vật liệu PBR 2D!`;
	}

	el('ds3dbBtnExtractColor')?.addEventListener('click', () => runOfflinePaletteExtraction('🎨 '));

	function syncAiModelControls() {
		const modelSel = el('ds3dbAiModel');
		const thinkSel = el('ds3dbAiThinking');
		const btnAi = el('ds3dbBtnAnalyzeAi');
		if (!modelSel) return;
		const modelId = modelSel.value || 'gemini-4-neon';
		const specs = CFG.aiModels || {};
		const spec = specs[modelId] || { short: 'Gemini 4 Neon', is_gemini_4: modelId.startsWith('gemini-4-'), thinking_levels: ['low', 'medium', 'high', 'xhigh'] };
		if (btnAi) {
			btnAi.textContent = `✨ AI Phân Tích Ảnh (${spec.short || modelId})`;
		}
		if (thinkSel) {
			const isG4 = Boolean(spec.is_gemini_4);
			thinkSel.hidden = !isG4;
			if (isG4) {
				const levels = Array.isArray(spec.thinking_levels) ? spec.thinking_levels : ['low', 'medium', 'high'];
				const xhighOpt = thinkSel.querySelector('option[value="xhigh"]');
				if (xhighOpt) xhighOpt.disabled = !levels.includes('xhigh');
				if (!levels.includes(thinkSel.value)) {
					thinkSel.value = levels.includes('high') ? 'high' : (levels[0] || 'medium');
				}
			}
		}
	}

	el('ds3dbAiModel')?.addEventListener('change', syncAiModelControls);
	syncAiModelControls();

	function compressPhotoForVision(dataUrl, maxDim = 1024) {
		return new Promise((resolve) => {
			const img = new Image();
			img.onload = () => {
				const scale = Math.min(1, maxDim / Math.max(img.width || 1, img.height || 1));
				const w = Math.max(64, Math.round((img.width || 512) * scale));
				const h = Math.max(64, Math.round((img.height || 512) * scale));
				const c = document.createElement('canvas');
				c.width = w;
				c.height = h;
				const ctx = c.getContext('2d');
				ctx.fillStyle = '#ffffff';
				ctx.fillRect(0, 0, w, h);
				ctx.drawImage(img, 0, 0, w, h);
				resolve({ mime: 'image/jpeg', data_base64: c.toDataURL('image/jpeg', 0.86) });
			};
			img.onerror = () => resolve({ mime: 'image/jpeg', data_base64: dataUrl });
			img.src = dataUrl;
		});
	}

	el('ds3dbBtnAnalyzeAi')?.addEventListener('click', async () => {
		const uploadedAngles = ANGLE_ORDER.filter((a) => Boolean(state.photos[a])).slice(0, 4);
		if (!uploadedAngles.length) {
			el('ds3dbAiStatus').textContent = 'Vui lòng tải ảnh sản phẩm (Chính diện) trước khi phân tích.';
			return;
		}

		const btn = el('ds3dbBtnAnalyzeAi');
		const modelId = el('ds3dbAiModel')?.value || CFG.defaultAiModel || 'gemini-4-neon';
		const thinkingLevel = el('ds3dbAiThinking')?.value || CFG.defaultThinking || 'high';
		const modelLabel = (CFG.aiModels && CFG.aiModels[modelId]?.short) || modelId;

		btn.disabled = true;
		el('ds3dbAiStatus').textContent = `⏳ ${modelLabel} đang phân tích ${uploadedAngles.length} góc ảnh để nhận diện cấu trúc 3D...`;

		try {
			const packedImages = await Promise.all(
				uploadedAngles.map(async (angle) => {
					const compressed = await compressPhotoForVision(state.photos[angle].dataUrl, 1024);
					return { angle, mime: compressed.mime, data_base64: compressed.data_base64 };
				})
			);

			const fd = new FormData();
			fd.append('action', 'despace_3d_builder_analyze');
			fd.append('nonce', CFG.analyzeNonce || '');
			fd.append('ai_model', modelId);
			fd.append('thinking_level', thinkingLevel);
			fd.append('images_json', JSON.stringify(packedImages));
			fd.append('image_base64', packedImages[0].data_base64);
			fd.append('image_mime', packedImages[0].mime);
			fd.append('product_name', el('ds3dbName')?.value || '');

			const resp = await fetch(CFG.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' });
			const json = await resp.json();

			if (json?.success && json.data?.mode === 'gemini_vision' && json.data.blueprint) {
				const ai = json.data.blueprint;
				state.blueprint = {
					...state.blueprint,
					...ai,
					top_preset: ai.top_preset || ai.primary_preset || state.blueprint.top_preset,
					top_hex: ai.top_hex || ai.primary_hex || state.blueprint.top_hex,
					use_custom_hex: Boolean(ai.primary_hex),
				};
				if (ai.name_vi && !el('ds3dbName').value.trim()) el('ds3dbName').value = ai.name_vi;
				if (ai.name_en && !el('ds3dbNameEn').value.trim()) el('ds3dbNameEn').value = ai.name_en;
				writeBlueprintToForm(state.blueprint);
				rebuildModel(true);
				setActiveStep(3);
				el('ds3dbAiStatus').textContent = `✨ ${json.data.message || 'AI đã dựng cấu trúc khớp ảnh!'}`;
			} else {
				const msg = json?.data?.message ? `${json.data.message} — ` : '';
				await runOfflinePaletteExtraction(msg);
			}
		} catch (err) {
			await runOfflinePaletteExtraction('Chế độ offline: ');
		} finally {
			btn.disabled = false;
		}
	});

	/* ------------------------------------------------------------------------
	 * Export Helpers (.GLB, .USDZ, 3D Studio PNG) & One-Click Publish
	 * ---------------------------------------------------------------------- */
	function closeAllPartsImmediate() {
		state.allOpen = false;
		for (const [part, st] of state.partStates.entries()) {
			st.current = 0;
			st.target = 0;
			const u = part.userData;
			const base = u.baseTranslation || [0, 0, 0];
			if (u.type === 'hinge_door') part.rotation.y = 0;
			else part.position.set(base[0], base[1], base[2]);
		}
		state.currentRoot?.updateMatrixWorld(true);
	}

	async function compileGlbBlob() {
		closeAllPartsImmediate();
		const exporter = new GLTFExporter();
		const clip = buildOpenAllAnimationClip(THREE, state.interactiveParts);
		const options = {
			binary: true,
			onlyVisible: true,
			animations: clip ? [clip] : [],
		};
		return new Promise((resolve, reject) => {
			exporter.parse(
				state.currentRoot,
				(result) => {
					if (result instanceof ArrayBuffer) {
						resolve(new Blob([result], { type: 'model/gltf-binary' }));
					} else {
						reject(new Error('GLTFExporter did not produce binary ArrayBuffer.'));
					}
				},
				(err) => reject(err || new Error('GLB export error')),
				options
			);
		});
	}

	async function compileUsdzBlob() {
		closeAllPartsImmediate();
		return exportSceneToUsdzBlob(THREE, state.currentRoot);
	}

	async function captureStudioThumbnailBlob() {
		closeAllPartsImmediate();
		fitCamera('three_quarter');
		renderer.render(scene, camera);
		return new Promise((resolve) => {
			renderer.domElement.toBlob((blob) => resolve(blob), 'image/png');
		});
	}

	function triggerBlobDownload(blob, filename) {
		const url = URL.createObjectURL(blob);
		const a = document.createElement('a');
		a.href = url;
		a.download = filename;
		document.body.appendChild(a);
		a.click();
		a.remove();
		setTimeout(() => URL.revokeObjectURL(url), 1500);
	}

	el('ds3dbBtnDlGlb')?.addEventListener('click', async () => {
		const sku = (el('ds3dbSku').value || 'despace-model').trim();
		const blob = await compileGlbBlob();
		triggerBlobDownload(blob, `${sku}.glb`);
	});

	el('ds3dbBtnDlUsdz')?.addEventListener('click', async () => {
		const sku = (el('ds3dbSku').value || 'despace-model').trim();
		const blob = await compileUsdzBlob();
		triggerBlobDownload(blob, `${sku}.usdz`);
	});

	function setProgress(pct, text) {
		el('ds3dbProgress').hidden = false;
		el('ds3dbProgressFill').style.width = `${pct}%`;
		el('ds3dbProgressText').textContent = text;
	}

	function showError(msg) {
		const box = el('ds3dbErrorBox');
		box.textContent = msg;
		box.hidden = false;
	}

	function clearMessages() {
		el('ds3dbErrorBox').hidden = true;
		el('ds3dbSuccessCard').hidden = true;
	}

	el('ds3dbBtnPublish')?.addEventListener('click', async () => {
		clearMessages();
		readFormIntoBlueprint();

		const name = el('ds3dbName').value.trim();
		const sku = el('ds3dbSku').value.trim();
		const regPrice = Number(el('ds3dbRegPrice').value) || 0;

		if (!name) {
			showError('Vui lòng nhập Tên sản phẩm (Tiếng Việt) trước khi xuất bản.');
			el('ds3dbName').focus();
			return;
		}
		if (!sku) {
			showError('Vui lòng nhập Mã SKU sản phẩm.');
			el('ds3dbSku').focus();
			return;
		}
		if (regPrice <= 0) {
			showError('Vui lòng nhập Giá bán niêm yết lớn hơn 0.');
			el('ds3dbRegPrice').focus();
			return;
		}

		const btn = el('ds3dbBtnPublish');
		btn.disabled = true;
		setActiveStep(4);

		try {
			setProgress(20, '1/4 Đang đóng gói mô hình PBR 3D chuẩn Khronos (.GLB) kèm khớp động...');
			const glbBlob = await compileGlbBlob();

			setProgress(48, '2/4 Đang đóng gói mô hình Apple AR Quick Look (.USDZ căn lề 64-byte)...');
			const usdzBlob = await compileUsdzBlob();

			setProgress(70, '3/4 Đang chụp ảnh đại diện Showroom 3D...');
			const thumbBlob = await captureStudioThumbnailBlob();

			setProgress(86, '4/4 Đang tạo sản phẩm WooCommerce mới và đồng bộ tệp 3D/AR...');
			const matLabel = MATERIAL_PRESETS[state.blueprint.primary_preset]?.label || state.blueprint.primary_preset;
			const meta = {
				name,
				name_en: el('ds3dbNameEn').value.trim(),
				sku,
				category: el('ds3dbCategory').value || state.blueprint.archetype,
				badge: el('ds3dbBadge').value,
				regular_price: regPrice,
				sale_price: Number(el('ds3dbSalePrice').value) || 0,
				stock_quantity: Math.max(0, Number(el('ds3dbStock').value) || 0),
				short_description: el('ds3dbShortDesc').value.trim(),
				allow_update_existing: el('ds3dbAllowUpdate').checked,
				material_label: matLabel,
				dimensions: {
					width: state.blueprint.width,
					depth: state.blueprint.depth,
					height: state.blueprint.height,
				},
				blueprint: state.blueprint,
				vertex_count: state.vertexCount,
				face_count: state.faceCount,
			};

			const fd = new FormData();
			fd.append('action', 'despace_3d_builder_publish');
			fd.append('nonce', CFG.publishNonce || '');
			fd.append('meta_json', JSON.stringify(meta));
			fd.append('glb_file', glbBlob, `${sku}.glb`);
			fd.append('usdz_file', usdzBlob, `${sku}.usdz`);
			if (thumbBlob) fd.append('thumb_file', thumbBlob, `${sku}-thumb.png`);

			for (const angle of ANGLE_ORDER) {
				if (state.photos[angle]?.file) {
					fd.append(`photo_${angle}`, state.photos[angle].file, `${sku}-${angle}.jpg`);
				}
			}

			const resp = await fetch(CFG.ajaxUrl, { method: 'POST', body: fd, credentials: 'same-origin' });
			const json = await resp.json();

			if (!resp.ok || !json?.success) {
				throw new Error(json?.data?.message || 'Xuất bản sản phẩm thất bại.');
			}

			setProgress(100, 'Hoàn tất! Sản phẩm mới cùng mô hình 3D (.GLB + .USDZ) đã lên kệ.');
			const res = json.data;
			const glbKb = Math.round((res.glb_bytes || glbBlob.size) / 1024);
			const usdzKb = Math.round((res.usdz_bytes || usdzBlob.size) / 1024);

			el('ds3dbSuccessTitle').textContent = res.is_new_product
				? `Đã thêm sản phẩm mới "${res.name}" kèm mô hình 3D!`
				: `Đã cập nhật sản phẩm "${res.name}" cùng mô hình 3D mới!`;
			el('ds3dbSuccessMeta').textContent =
				`Product ID #${res.product_id} • SKU: ${res.sku} • .GLB (${glbKb} KB) + .USDZ (${usdzKb} KB) • Trạng thái: Đã xuất bản (AR Ready)`;
			el('ds3dbLinkView').href = res.permalink || '#';
			el('ds3dbLinkEdit').href = res.edit_url || '#';
			el('ds3dbSuccessCard').hidden = false;

			if (res.next_sku) {
				CFG.suggestedSku = res.next_sku;
			}
		} catch (err) {
			showError(`Lỗi: ${err.message || err}`);
		} finally {
			btn.disabled = false;
		}
	});

	el('ds3dbBtnResetNew')?.addEventListener('click', () => {
		clearMessages();
		el('ds3dbProgress').hidden = true;
		el('ds3dbName').value = '';
		el('ds3dbNameEn').value = '';
		el('ds3dbShortDesc').value = '';
		el('ds3dbSalePrice').value = '';
		el('ds3dbSku').value = CFG.suggestedSku || `AXG-STR-${Math.floor(100 + Math.random() * 899)}`;
		el('ds3dbAllowUpdate').checked = false;
		ANGLE_ORDER.forEach((a) => { state.photos[a] = null; });
		renderPhotoSlots();
		setActiveStep(1);
		window.scrollTo({ top: 0, behavior: 'smooth' });
	});

	// Initial Boot Render
	writeBlueprintToForm(state.blueprint);
	rebuildModel(true);
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', () => {
		bootStudio().catch((err) => console.error('[DeSpace Dựng 3D] Init error:', err));
	});
} else {
	bootStudio().catch((err) => console.error('[DeSpace Dựng 3D] Init error:', err));
}
