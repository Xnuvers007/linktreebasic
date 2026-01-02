from PIL import Image
import os

# ===== BASE DIRECTORY (folder includes) =====
BASE_DIR = os.path.dirname(os.path.abspath(__file__))

# ===== CONFIG =====
SOURCE_IMAGE = os.path.join(BASE_DIR, "logo.png")
OUTPUT_DIR = os.path.join(BASE_DIR, "../assets")

ICON_SIZES = [
    16, 32,
    72, 96,
    128, 144,
    152, 192,
    384, 512
]

# ===== CREATE OUTPUT DIR =====
os.makedirs(OUTPUT_DIR, exist_ok=True)

# ===== LOAD IMAGE =====
img = Image.open(SOURCE_IMAGE).convert("RGBA")

# ===== GENERATE PNG ICONS =====
for size in ICON_SIZES:
    icon = img.resize((size, size), Image.LANCZOS)
    icon_path = os.path.join(OUTPUT_DIR, f"icon-{size}.png")
    icon.save(icon_path, format="PNG")
    print(f"Generated: {icon_path}")

# ===== GENERATE favicon.ico =====
favicon_sizes = [(16, 16), (32, 32), (48, 48)]
favicon_images = [img.resize(size, Image.LANCZOS) for size in favicon_sizes]

favicon_path = os.path.join(BASE_DIR, "../favicon.ico")
favicon_images[0].save(
    favicon_path,
    format="ICO",
    sizes=favicon_sizes
)

print("✅ All icons generated successfully!")
print(f"Generated: {favicon_path}")