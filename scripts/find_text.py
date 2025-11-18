#!/usr/bin/env python3
import sys, json
from pdfminer.high_level import extract_pages
from pdfminer.layout import LTTextContainer, LTTextLine, LTChar, LTAnno

if len(sys.argv) < 3:
    print("ERROR: Argumen kurang")
    sys.exit(1)

pdf_path = sys.argv[1]
search_keys = sys.argv[2:]  # bisa banyak argumen

results = []

for search_text in search_keys:
    found = False
    for page_number, page_layout in enumerate(extract_pages(pdf_path), start=1):
        page_height = page_layout.bbox[3]

        for element in page_layout:
            if isinstance(element, LTTextContainer):
                text_chars = []
                coords = []

                for line in element:
                    # kalau line bisa di-loop (LTTextLineHorizontal)
                    if hasattr(line, "__iter__"):
                        for obj in line:
                            if isinstance(obj, LTChar):
                                text_chars.append(obj.get_text())
                                coords.append((obj.x0, obj.y0))
                            elif isinstance(obj, LTAnno):
                                text_chars.append(" ")
                                coords.append(coords[-1] if coords else (0, 0))
                    # kalau langsung LTChar
                    elif isinstance(line, LTChar):
                        text_chars.append(line.get_text())
                        coords.append((line.x0, line.y0))

                text = "".join(text_chars)
                idx = text.find(search_text)

                if idx >= 0 and idx < len(coords):
                    x0, y0 = coords[idx]
                    x_pos = x0
                    y_pos = page_height - y0  # konversi ke top-left (FPDI)

                    results.append({
                        "field": search_text,
                        "page": page_number,
                        "x": round(float(x_pos), 2),
                        "y": round(float(y_pos), 2)
                    })
                    found = True
                    break
        if found:
            break

if results:
    print(json.dumps(results, ensure_ascii=False))
else:
    print("NOT FOUND")
