import base64
import json
import os
import sys


def fail(message: str, details: str | None = None, code: int = 1) -> None:
    payload = {"success": False, "error": message}
    if details:
        payload["details"] = details
    sys.stdout.write(json.dumps(payload))
    sys.exit(code)


try:
    import cv2
except Exception as exc:  # pragma: no cover
    fail(
        "opencv-python is not installed",
        "Install it with: pip install opencv-python",
        2,
    )

try:
    import numpy as np
except Exception as exc:  # pragma: no cover
    fail(
        "numpy is not installed",
        "Install it with: pip install numpy",
        2,
    )

try:
    import pytesseract
except Exception as exc:  # pragma: no cover
    fail(
        "pytesseract is not installed",
        "Install it with: pip install pytesseract",
        2,
    )


def resolve_tesseract_cmd() -> str | None:
    candidates = [
        os.environ.get("TESSERACT_CMD"),
        r"C:\Program Files\Tesseract-OCR\tesseract.exe",
        r"C:\Program Files (x86)\Tesseract-OCR\tesseract.exe",
    ]
    for candidate in candidates:
        if candidate and os.path.isfile(candidate):
            return candidate
    return None


def upscale(image, factor: float = 2.0):
    height, width = image.shape[:2]
    width = max(1, int(width * factor))
    height = max(1, int(height * factor))
    return cv2.resize(image, (width, height), interpolation=cv2.INTER_CUBIC)


def collect_text_candidates(gray_image):
    base = upscale(gray_image, 2.2)
    blurred = cv2.GaussianBlur(base, (5, 5), 0)
    adaptive = cv2.adaptiveThreshold(
        blurred,
        255,
        cv2.ADAPTIVE_THRESH_GAUSSIAN_C,
        cv2.THRESH_BINARY,
        31,
        11,
    )
    otsu = cv2.threshold(blurred, 0, 255, cv2.THRESH_BINARY + cv2.THRESH_OTSU)[1]
    inverted = cv2.bitwise_not(adaptive)
    denoised = cv2.medianBlur(adaptive, 3)

    return [
        ("adaptive_psm7", adaptive, r"--oem 3 --psm 7"),
        ("adaptive_psm10", adaptive, r"--oem 3 --psm 10"),
        ("denoised_psm7", denoised, r"--oem 3 --psm 7"),
        ("otsu_psm7", otsu, r"--oem 3 --psm 7"),
        ("inverted_psm7", inverted, r"--oem 3 --psm 7"),
        ("adaptive_psm11", adaptive, r"--oem 3 --psm 11"),
    ]


def score_text(text: str) -> int:
    compact = "".join(ch for ch in text if ch.isalnum())
    if not compact:
        return 0

    alpha = sum(1 for ch in compact if ch.isalpha())
    digits = sum(1 for ch in compact if ch.isdigit())
    return len(compact) * 10 + alpha * 3 + digits


def main() -> None:
    raw = sys.stdin.read()
    if not raw.strip():
        fail("No JSON payload received")

    try:
        payload = json.loads(raw)
    except json.JSONDecodeError:
        fail("Invalid JSON payload")

    image_data = payload.get("imageData")
    if not isinstance(image_data, str) or not image_data:
        fail("Missing imageData field")

    if "," in image_data:
        image_data = image_data.split(",", 1)[1]

    try:
        image_bytes = base64.b64decode(image_data)
    except Exception:
        fail("Invalid base64 image data")

    np_buffer = np.frombuffer(image_bytes, dtype=np.uint8)
    frame_bgr = cv2.imdecode(np_buffer, cv2.IMREAD_COLOR)

    if frame_bgr is None:
        fail("Unable to decode image with OpenCV")

    # Convert BGR to RGB before OCR, as requested.
    frame_rgb = cv2.cvtColor(frame_bgr, cv2.COLOR_BGR2RGB)

    gray = cv2.cvtColor(frame_rgb, cv2.COLOR_RGB2GRAY)

    tesseract_cmd = resolve_tesseract_cmd()
    if tesseract_cmd:
        pytesseract.pytesseract.tesseract_cmd = tesseract_cmd

    try:
        best_text = ""
        best_score = -1

        for _, candidate_image, config in collect_text_candidates(gray):
            text = pytesseract.image_to_string(candidate_image, lang="eng", config=config)
            cleaned = " ".join(text.split()).strip()
            candidate_score = score_text(cleaned)

            if candidate_score > best_score:
                best_score = candidate_score
                best_text = cleaned
    except pytesseract.TesseractNotFoundError:
        fail(
            "Tesseract OCR is not installed on this machine",
            "Install Tesseract and optionally set TESSERACT_CMD.",
            3,
        )
    except Exception as exc:
        fail("OCR processing failed", str(exc), 4)

    sys.stdout.write(
        json.dumps(
            {
                "success": True,
                "text": best_text,
            }
        )
    )


if __name__ == "__main__":
    main()
